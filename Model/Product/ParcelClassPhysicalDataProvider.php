<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model\Product;

use Hryvinskyi\DeliveryServices\Api\Data\ProductPhysicalDataInterface;
use Hryvinskyi\DeliveryServices\Api\Data\ProductPhysicalDataInterfaceFactory;
use Hryvinskyi\DeliveryServices\Api\ProductPhysicalDataProviderInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassConfigInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassesInterface;

/**
 * Gives a product of a parcel class the sides of the class's box, over whatever the catalogue says of its own sides
 *
 * A product without a class, or with one the shop does not list, counts as the default class; when there is none it
 * keeps what the catalogue knows of it. Weights and attribute values are never changed. Until the shop lists classes
 * and chooses the attribute that names them, the catalogue's answer is passed on as it is.
 */
class ParcelClassPhysicalDataProvider implements ProductPhysicalDataProviderInterface
{
    /**
     * @param ProductPhysicalDataProviderInterface $inner Reads the catalogue
     * @param ParcelClassesInterface $parcelClasses
     * @param ParcelClassConfigInterface $config
     * @param ProductPhysicalDataInterfaceFactory $physicalDataFactory
     */
    public function __construct(
        private readonly ProductPhysicalDataProviderInterface $inner,
        private readonly ParcelClassesInterface $parcelClasses,
        private readonly ParcelClassConfigInterface $config,
        private readonly ProductPhysicalDataInterfaceFactory $physicalDataFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function get(int $storeId, array $productIds, array $attributeCodes): array
    {
        $classAttribute = $this->config->getClassAttribute($storeId);
        if ($classAttribute === null || $this->parcelClasses->getAll($storeId) === []) {
            return $this->inner->get($storeId, $productIds, $attributeCodes);
        }

        $result = $this->inner->get($storeId, $productIds, [...$attributeCodes, $classAttribute]);
        $default = $this->parcelClasses->getDefault($storeId);
        // The catalogue leaves out a product it knows nothing about, so the requested ids are gone through.
        foreach ($productIds as $productId) {
            $known = $result[$productId] ?? null;
            $code = $known?->getAttributeValue($classAttribute) ?? '';
            $class = $this->parcelClasses->find($storeId, $code) ?? $default;
            if ($class !== null) {
                $result[$productId] = $this->boxed($class, $known, $attributeCodes);
            }
        }

        return $result;
    }

    /**
     * Build the physical data of a product that ships in a box
     *
     * @param ParcelClassInterface $class
     * @param ProductPhysicalDataInterface|null $known Null when the catalogue knows nothing of the product
     * @param list<string> $attributeCodes Attributes the rules read
     * @return ProductPhysicalDataInterface
     */
    private function boxed(
        ParcelClassInterface $class,
        ?ProductPhysicalDataInterface $known,
        array $attributeCodes
    ): ProductPhysicalDataInterface {
        $values = [];
        foreach ($attributeCodes as $code) {
            $values[$code] = $known?->getAttributeValue($code);
        }

        return $this->physicalDataFactory->create([
            'weightKg' => $known?->getWeightKg(),
            'lengthCm' => $class->getLengthCm(),
            'widthCm' => $class->getWidthCm(),
            'heightCm' => $class->getHeightCm(),
            'attributeValues' => $values,
        ]);
    }
}
