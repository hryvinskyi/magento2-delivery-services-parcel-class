<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Api;

/**
 * The stored settings of the parcel classes, as seen in a store view
 */
interface ParcelClassConfigInterface
{
    /**
     * Get the code of the product attribute that names a product's class
     *
     * @param int $storeId
     * @return string|null Null when none is chosen
     */
    public function getClassAttribute(int $storeId): ?string;

    /**
     * Get the classes as they are stored
     *
     * @param int $storeId
     * @return string JSON rows; empty when the shop lists none
     */
    public function getStoredClasses(int $storeId): string;

    /**
     * Get the code of the class of the products that have none of their own
     *
     * @param int $storeId
     * @return string Empty when none is chosen
     */
    public function getDefaultClassCode(int $storeId): string;
}
