<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model\Action;

use Hryvinskyi\DeliveryServices\Api\MoneyConverterInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Action\ActionPhase;
use Hryvinskyi\DeliveryServicesApi\Api\Action\ActionTypeInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Data\ActionInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Engine\EvaluationContextInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Exception\InvalidCatalogueEntryException;

/**
 * Action `price_per_volume_step`: sets the price to the amount for each started step of the basket's volume
 *
 * The threshold is the volume of one step in cubic centimetres: with the volume of a box, the price is the amount for
 * each box the basket fills or starts. At least one step is charged, also for a basket without a known volume. The
 * amount is rounded to whole pence once, before it is multiplied.
 */
class PricePerVolumeStep implements ActionTypeInterface
{
    public const string CODE = 'price_per_volume_step';

    private const string PENCE = 'pence';
    private const string THRESHOLD = 'threshold';

    /**
     * The volumetric divisor at which the volumetric weight in kilograms is the volume in cubic centimetres
     */
    private const int VOLUME_DIVISOR = 1;

    /**
     * Part of a step that starts no new one: a sum of volumes can exceed a whole number of steps by binary rounding
     */
    private const float TOLERANCE = 1e-9;

    /**
     * @param MoneyConverterInterface $money
     */
    public function __construct(
        private readonly MoneyConverterInterface $money
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getPhase(): ActionPhase
    {
        return ActionPhase::Price;
    }

    /**
     * @inheritDoc
     *
     * @return array{pence: int, threshold: float}
     */
    public function compile(ActionInterface $action): array
    {
        return [
            self::PENCE => $this->money->toPence($this->amount($action)),
            self::THRESHOLD => $this->threshold($action),
        ];
    }

    /**
     * @inheritDoc
     *
     * @throws \UnexpectedValueException When a compiled value is missing or is not a number
     */
    public function apply(array $compiled, int $pricePence, EvaluationContextInterface $context): int
    {
        $volumeCm3 = $context->getVolumetricWeightKg(self::VOLUME_DIVISOR);
        $startedSteps = (int) ceil($volumeCm3 / $this->number($compiled, self::THRESHOLD) - self::TOLERANCE);

        return (int) $this->number($compiled, self::PENCE) * max(1, $startedSteps);
    }

    /**
     * Get the price of one step
     *
     * @param ActionInterface $action
     * @return float Zero or more
     * @throws InvalidCatalogueEntryException When the amount is missing, not a finite number or negative
     */
    private function amount(ActionInterface $action): float
    {
        $amount = $action->getAmount();
        if ($amount === null) {
            throw new InvalidCatalogueEntryException(
                __('The action type "%1" needs an amount: the price of one volume step.', self::CODE)
            );
        }
        if (!is_finite($amount) || $amount < 0) {
            throw new InvalidCatalogueEntryException(
                __('The amount %1 of the action type "%2" must be a number of zero or more.', $amount, self::CODE)
            );
        }

        return $amount;
    }

    /**
     * Get the volume of one step
     *
     * @param ActionInterface $action
     * @return float Cubic centimetres, above zero
     * @throws InvalidCatalogueEntryException When the threshold is missing, not a finite number or not above zero
     */
    private function threshold(ActionInterface $action): float
    {
        $threshold = $action->getThreshold();
        if ($threshold === null) {
            throw new InvalidCatalogueEntryException(
                __('The action type "%1" needs a threshold: the volume of one step in cm³.', self::CODE)
            );
        }
        if (!is_finite($threshold) || $threshold <= 0) {
            throw new InvalidCatalogueEntryException(
                __('The threshold %1 of the action type "%2" must be a number above zero.', $threshold, self::CODE)
            );
        }

        return $threshold;
    }

    /**
     * Read a number of a compiled action, which is an integer when a whole number went through JSON
     *
     * @param array<string,mixed> $compiled
     * @param string $key
     * @return float
     * @throws \UnexpectedValueException When the value is missing or is not a number
     */
    private function number(array $compiled, string $key): float
    {
        $value = $compiled[$key] ?? null;
        if (!is_int($value) && !is_float($value)) {
            throw new \UnexpectedValueException(
                sprintf('The compiled "%s" of the action type "%s" is missing or is not a number.', $key, self::CODE)
            );
        }

        return (float) $value;
    }
}
