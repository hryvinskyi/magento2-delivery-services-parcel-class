<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake;

use Hryvinskyi\DeliveryServices\Api\ProductPhysicalDataProviderInterface;
use Hryvinskyi\DeliveryServices\Model\Product\ProductPhysicalData;

/**
 * What the catalogue knows of a test's products
 *
 * As with the real catalogue, an attribute nobody asked for is not answered, and a product that is not stated is
 * missing from the answer.
 */
class CataloguePhysicalData implements ProductPhysicalDataProviderInterface
{
    /**
     * @param array<int,array{weight:float|null,sides:array{float|null,float|null,float|null},
     *     attributes:array<string,string>}> $products Keyed by product id
     */
    public function __construct(
        private readonly array $products
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $storeId, array $productIds, array $attributeCodes): array
    {
        $result = [];
        foreach (array_intersect_key($this->products, array_flip($productIds)) as $productId => $product) {
            $result[$productId] = new ProductPhysicalData(
                $product['weight'],
                $product['sides'][0],
                $product['sides'][1],
                $product['sides'][2],
                array_intersect_key($product['attributes'], array_flip($attributeCodes))
            );
        }

        return $result;
    }
}
