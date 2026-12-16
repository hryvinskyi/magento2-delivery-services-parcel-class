<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Api\Data;

/**
 * A standard box the shop ships products in, known by its code
 *
 * Valid by construction: it has a code and three sides above zero. An implementation refuses anything else with an
 * `\InvalidArgumentException` when it is created.
 *
 * @api
 */
interface ParcelClassInterface
{
    /**
     * Get the code of the class, as the shop wrote it
     *
     * @return string Non-empty code
     */
    public function getCode(): string;

    /**
     * Get the length of the box
     *
     * @return float Centimetres, above zero
     */
    public function getLengthCm(): float;

    /**
     * Get the width of the box
     *
     * @return float Centimetres, above zero
     */
    public function getWidthCm(): float;

    /**
     * Get the height of the box
     *
     * @return float Centimetres, above zero
     */
    public function getHeightCm(): float;

    /**
     * Get the volume of the box
     *
     * @return float Cubic centimetres: the product of the three sides
     */
    public function getVolumeCm3(): float;
}
