<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model;

use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Model\Exception\InvalidParcelClassException;

/**
 * A standard box, refused at construction unless it has a code and three sides above zero
 *
 * Created through the generated `ParcelClassInterfaceFactory`, with the constructor arguments by name.
 */
class ParcelClass implements ParcelClassInterface
{
    /**
     * @param string $code Must not be blank
     * @param float $lengthCm Must be above zero
     * @param float $widthCm Must be above zero
     * @param float $heightCm Must be above zero
     * @throws InvalidParcelClassException When the code is blank or a side is not above zero
     */
    public function __construct(
        private readonly string $code,
        private readonly float $lengthCm,
        private readonly float $widthCm,
        private readonly float $heightCm
    ) {
        if (trim($code) === '') {
            throw new InvalidParcelClassException(
                ParcelClassRefusal::BlankCode,
                '',
                'A parcel class needs a code; the code is blank.'
            );
        }
        if (!($lengthCm > 0.0 && $widthCm > 0.0 && $heightCm > 0.0)) {
            throw new InvalidParcelClassException(
                ParcelClassRefusal::SideNotAboveZero,
                $code,
                sprintf('Parcel class "%s" needs a length, a width and a height that are numbers above zero.', $code)
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLengthCm(): float
    {
        return $this->lengthCm;
    }

    /**
     * @inheritDoc
     */
    public function getWidthCm(): float
    {
        return $this->widthCm;
    }

    /**
     * @inheritDoc
     */
    public function getHeightCm(): float
    {
        return $this->heightCm;
    }

    /**
     * @inheritDoc
     */
    public function getVolumeCm3(): float
    {
        return $this->lengthCm * $this->widthCm * $this->heightCm;
    }
}
