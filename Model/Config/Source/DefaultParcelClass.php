<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model\Config\Source;

use Hryvinskyi\DeliveryServices\Api\WebsiteDefaultStoreInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassesInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Lists the choices for products without a parcel class: no class, and each class of the scope being configured
 */
class DefaultParcelClass implements OptionSourceInterface
{
    /**
     * @param ParcelClassesInterface $parcelClasses
     * @param RequestInterface $request Names the website the configuration page is opened for
     * @param StoreManagerInterface $storeManager
     * @param WebsiteDefaultStoreInterface $websiteDefaultStore
     */
    public function __construct(
        private readonly ParcelClassesInterface $parcelClasses,
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $storeManager,
        private readonly WebsiteDefaultStoreInterface $websiteDefaultStore
    ) {
    }

    /**
     * @inheritDoc
     *
     * @return list<array{value: string, label: \Magento\Framework\Phrase|string}>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '', 'label' => __('No default class')]];
        foreach ($this->parcelClasses->getAll($this->storeId()) as $class) {
            $options[] = ['value' => $class->getCode(), 'label' => $class->getCode()];
        }

        return $options;
    }

    /**
     * Get a store view that sees the settings of the scope being configured
     *
     * @return int The admin store view for the default scope, and for a website that has no store view of its own
     */
    private function storeId(): int
    {
        $website = $this->request->getParam('website');
        if (!is_scalar($website) || (string) $website === '') {
            return Store::DEFAULT_STORE_ID;
        }

        try {
            return $this->websiteDefaultStore->getDefaultStoreId(
                (string) $this->storeManager->getWebsite((string) $website)->getCode()
            );
        } catch (LocalizedException) {
            return Store::DEFAULT_STORE_ID;
        }
    }
}
