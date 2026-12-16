<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake;

use Hryvinskyi\DeliveryServices\Api\StoreWebsiteCodeInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterfaceFactory;
use Hryvinskyi\DeliveryServicesParcelClass\Model\Config\ParcelClassConfig;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ConfiguredParcelClasses;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClass;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClassCodeKey;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClassRowReader;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Builds the real parcel classes of a shop from the settings a test states, as they are stored
 *
 * Store view 1 belongs to the website `base`, store view 2 to the website `second`.
 *
 * @phpstan-require-extends TestCase
 */
trait BuildsParcelClasses
{
    /**
     * Build the settings of the websites
     *
     * @param array<string, array<string, string>> $settings Website code => field of the carrier's group => value
     * @return ParcelClassConfig
     */
    private function parcelClassConfig(array $settings): ParcelClassConfig
    {
        $values = [];
        foreach ($settings as $websiteCode => $fields) {
            foreach ($fields as $field => $value) {
                $values[$websiteCode]['carriers/deliveryservices/' . $field] = $value;
            }
        }
        $websites = $this->createStub(StoreWebsiteCodeInterface::class);
        $websites->method('getWebsiteCode')->willReturnMap([[1, 'base'], [2, 'second']]);

        return new ParcelClassConfig(new WebsiteScopeConfig($values), $websites);
    }

    /**
     * Build the parcel classes the settings list
     *
     * @param ParcelClassConfig $config
     * @param LoggerInterface $logger
     * @return ConfiguredParcelClasses
     */
    private function parcelClasses(
        ParcelClassConfig $config,
        LoggerInterface $logger = new RecordingLogger()
    ): ConfiguredParcelClasses {
        return new ConfiguredParcelClasses(
            $config,
            new Json(),
            $this->parcelClassRowReader(),
            new ParcelClassCodeKey(),
            $logger
        );
    }

    /**
     * Build the reader of the setting's rows
     *
     * @return ParcelClassRowReader
     */
    private function parcelClassRowReader(): ParcelClassRowReader
    {
        $factory = $this->createStub(ParcelClassInterfaceFactory::class);
        $factory->method('create')->willReturnCallback($this->createParcelClass(...));

        return new ParcelClassRowReader($factory, new ParcelClassCodeKey());
    }

    /**
     * Create a class the way the generated factory does: from the constructor arguments by name
     *
     * @param array{code: string, lengthCm: float, widthCm: float, heightCm: float} $data
     * @return ParcelClass
     */
    private function createParcelClass(array $data): ParcelClass
    {
        return new ParcelClass(...$data);
    }
}
