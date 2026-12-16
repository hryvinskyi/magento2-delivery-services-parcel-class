<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Model\Action;

use Hryvinskyi\DeliveryServices\Model\Engine\Money;
use Hryvinskyi\DeliveryServicesApi\Api\Action\ActionPhase;
use Hryvinskyi\DeliveryServicesApi\Api\Data\ActionInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Engine\EvaluationContextInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Exception\InvalidCatalogueEntryException;
use Hryvinskyi\DeliveryServicesParcelClass\Model\Action\PricePerVolumeStep;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The action `price_per_volume_step` charges its amount for each started step of the basket's volume
 *
 * The amount has half a cent, so a price that is multiplied before it is rounded to whole cents comes out different.
 */
class PricePerVolumeStepTest extends TestCase
{
    private const float AMOUNT = 4.125;
    private const float STEP_CM3 = 12000000.0;

    /**
     * @var PricePerVolumeStep
     */
    private PricePerVolumeStep $type;

    /**
     * @inheritDoc
     */
    protected function setUp(): void
    {
        $this->type = new PricePerVolumeStep(new Money());
    }

    /**
     * The price is set before any rule adjusts it, and the first matching rule of the phase sets it
     *
     * @return void
     */
    public function testTakesPartInThePricePhase(): void
    {
        self::assertSame(ActionPhase::Price, $this->type->getPhase());
    }

    /**
     * @param float $volumeCm3
     * @param int $expectedPence
     * @return void
     */
    #[DataProvider('volumes')]
    public function testEachStartedStepIsCharged(float $volumeCm3, int $expectedPence): void
    {
        $compiled = $this->type->compile($this->action(self::AMOUNT, self::STEP_CM3));

        self::assertSame($expectedPence, $this->type->apply($compiled, 0, $this->basketOf($volumeCm3)));
    }

    /**
     * Volume of the basket and the price in cents
     *
     * @return array<string, array{float, int}>
     */
    public static function volumes(): array
    {
        return [
            'no known volume' => [0.0, 413],
            'exactly one step' => [12000000.0, 413],
            'just over one step' => [12000001.0, 826],
            'over two steps and not over three' => [30000000.0, 1239],
        ];
    }

    /**
     * Thirteen lines that fill one step add up to a little more than it in binary floating point
     *
     * The excess is more than a billionth of a cubic centimetre, so it is within the tolerance only because that is
     * a part of the step.
     *
     * @return void
     */
    public function testTheRoundingNoiseOfASumStartsNoStep(): void
    {
        $volumeCm3 = array_sum(array_fill(0, 13, self::STEP_CM3 / 13));
        self::assertGreaterThan(1e-9, $volumeCm3 - self::STEP_CM3);
        $compiled = $this->type->compile($this->action(self::AMOUNT, self::STEP_CM3));

        self::assertSame(413, $this->type->apply($compiled, 0, $this->basketOf($volumeCm3)));
    }

    /**
     * A compiled action is cached as JSON, which gives a whole threshold back as an integer
     *
     * @return void
     */
    public function testAnIntegerThresholdFromTheCacheIsRead(): void
    {
        $cached = json_encode($this->type->compile($this->action(self::AMOUNT, self::STEP_CM3)), JSON_THROW_ON_ERROR);
        /** @var array<string, mixed> $compiled */
        $compiled = json_decode($cached, true, 512, JSON_THROW_ON_ERROR);
        self::assertContains(12000000, $compiled);

        self::assertSame(1239, $this->type->apply($compiled, 0, $this->basketOf(30000000.0)));
    }

    /**
     * A damaged cache entry is an error, never a price of nothing
     *
     * @return void
     */
    public function testACompiledActionWithoutItsAmountGivesNoPrice(): void
    {
        $compiled = $this->type->compile($this->action(self::AMOUNT, self::STEP_CM3));

        $this->expectException(\UnexpectedValueException::class);

        $this->type->apply(array_diff_key($compiled, ['pence' => null]), 0, $this->basketOf(12000000.0));
    }

    /**
     * An amount of zero makes the delivery free
     *
     * @return void
     */
    public function testAnAmountOfZeroIsAPrice(): void
    {
        $compiled = $this->type->compile($this->action(0.0, self::STEP_CM3));

        self::assertSame(0, $this->type->apply($compiled, 0, $this->basketOf(30000000.0)));
    }

    /**
     * @param float|null $amount
     * @param float|null $threshold
     * @param string $reason Part of the refusal's sentence
     * @return void
     */
    #[DataProvider('unusableActions')]
    public function testAnActionWithoutAUsableAmountAndThresholdIsRefused(
        ?float $amount,
        ?float $threshold,
        string $reason
    ): void {
        $this->expectException(InvalidCatalogueEntryException::class);
        $this->expectExceptionMessage($reason);

        $this->type->compile($this->action($amount, $threshold));
    }

    /**
     * Amount, threshold and the part of the action the refusal names
     *
     * @return array<string, array{float|null, float|null, string}>
     */
    public static function unusableActions(): array
    {
        return [
            'no amount' => [null, self::STEP_CM3, 'needs an amount'],
            'an infinite amount' => [INF, self::STEP_CM3, 'The amount INF'],
            'a negative amount' => [-0.01, self::STEP_CM3, 'The amount -0.01'],
            'no threshold' => [self::AMOUNT, null, 'needs a threshold'],
            'an infinite threshold' => [self::AMOUNT, INF, 'The threshold INF'],
            'a threshold of zero' => [self::AMOUNT, 0.0, 'The threshold 0'],
        ];
    }

    /**
     * Build a rule's action
     *
     * @param float|null $amount
     * @param float|null $threshold
     * @return ActionInterface
     */
    private function action(?float $amount, ?float $threshold): ActionInterface
    {
        $action = $this->createStub(ActionInterface::class);
        $action->method('getType')->willReturn('price_per_volume_step');
        $action->method('getAmount')->willReturn($amount);
        $action->method('getThreshold')->willReturn($threshold);

        return $action;
    }

    /**
     * Build the context of a basket, whose volume is its volumetric weight at one cubic centimetre per kilogram
     *
     * @param float $volumeCm3
     * @return EvaluationContextInterface
     */
    private function basketOf(float $volumeCm3): EvaluationContextInterface
    {
        $context = $this->createStub(EvaluationContextInterface::class);
        $context->method('getVolumetricWeightKg')->willReturnMap([[1, $volumeCm3]]);

        return $context;
    }
}
