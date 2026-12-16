<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Api;

use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;

/**
 * The parcel classes a shop lists, as seen in a store view
 *
 * No two classes of a shop have the same code; codes that differ only in letter case are the same code.
 *
 * @api
 */
interface ParcelClassesInterface
{
    /**
     * Get every class, the smallest volume first
     *
     * @param int $storeId
     * @return list<ParcelClassInterface> Empty when the shop lists none
     */
    public function getAll(int $storeId): array;

    /**
     * Find a class by its code, whatever the letter case and the spaces around it
     *
     * @param int $storeId
     * @param string $code
     * @return ParcelClassInterface|null Null when the shop lists no such class
     */
    public function find(int $storeId, string $code): ?ParcelClassInterface;

    /**
     * Get the class of the products that have none of their own
     *
     * @param int $storeId
     * @return ParcelClassInterface|null Null when the shop chose none, or the chosen one is no longer listed
     */
    public function getDefault(int $storeId): ?ParcelClassInterface;
}
