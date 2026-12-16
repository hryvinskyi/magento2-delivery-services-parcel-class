<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model\Config;

use Hryvinskyi\DeliveryServices\Api\StoreWebsiteCodeInterface;
use Hryvinskyi\DeliveryServicesApi\Api\DeliveryCarrierInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassConfigInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The parcel class settings, read from the carrier's group at the scope of the store view's website
 */
class ParcelClassConfig implements ParcelClassConfigInterface
{
    private const string XML_PATH = 'carriers/' . DeliveryCarrierInterface::CODE . '/';
    private const string CLASS_ATTRIBUTE = 'parcel_class_attribute';
    private const string CLASSES = 'parcel_classes';
    private const string DEFAULT_CLASS = 'parcel_class_default';

    /**
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreWebsiteCodeInterface $storeWebsiteCode
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly StoreWebsiteCodeInterface $storeWebsiteCode
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getClassAttribute(int $storeId): ?string
    {
        $code = $this->read(self::CLASS_ATTRIBUTE, $storeId);

        return $code !== '' ? $code : null;
    }

    /**
     * @inheritDoc
     */
    public function getStoredClasses(int $storeId): string
    {
        return $this->read(self::CLASSES, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function getDefaultClassCode(int $storeId): string
    {
        return $this->read(self::DEFAULT_CLASS, $storeId);
    }

    /**
     * Read a field of the carrier's group
     *
     * @param string $field
     * @param int $storeId
     * @return string Empty when nothing is stored
     */
    private function read(string $field, int $storeId): string
    {
        $value = $this->scopeConfig->getValue(
            self::XML_PATH . $field,
            ScopeInterface::SCOPE_WEBSITES,
            $this->storeWebsiteCode->getWebsiteCode($storeId)
        );

        return is_string($value) ? trim($value) : '';
    }
}
