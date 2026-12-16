<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Model\Config\Source;

use Hryvinskyi\DeliveryServices\Api\WebsiteDefaultStoreInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\ParcelClassesInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Model\Config\Source\DefaultParcelClass;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClass;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Store\Api\Data\WebsiteInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The default class is chosen among the classes of the scope being configured, or is none
 */
class DefaultParcelClassTest extends TestCase
{
    /**
     * @param string|null $websiteId Website the configuration page is opened for; null for the default scope
     * @param string $listedClass The class that scope lists
     * @return void
     */
    #[DataProvider('configuredScopes')]
    public function testOffersNoDefaultClassAndThenEachClassOfTheScope(?string $websiteId, string $listedClass): void
    {
        $options = array_map(
            static fn (array $option): array => [$option['value'], (string) $option['label']],
            $this->source($websiteId)->toOptionArray()
        );

        self::assertSame([['', 'No default class'], [$listedClass, $listedClass]], $options);
    }

    /**
     * @return array<string, array{string|null, string}>
     */
    public static function configuredScopes(): array
    {
        return [
            'the default scope' => [null, 'Everywhere'],
            'a website' => ['3', 'Third website'],
            'a website without a store view' => ['4', 'Everywhere'],
        ];
    }

    /**
     * Build the source for a configuration page
     *
     * Website 3 has the default store view 7; website 4 has none.
     *
     * @param string|null $websiteId
     * @return DefaultParcelClass
     */
    private function source(?string $websiteId): DefaultParcelClass
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name): ?string => $name === 'website' ? $websiteId : null
        );

        $website = $this->createStub(WebsiteInterface::class);
        $website->method('getCode')->willReturn('third');
        $emptyWebsite = $this->createStub(WebsiteInterface::class);
        $emptyWebsite->method('getCode')->willReturn('empty');
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getWebsite')->willReturnMap([['3', $website], ['4', $emptyWebsite]]);

        $defaultStore = $this->createStub(WebsiteDefaultStoreInterface::class);
        $defaultStore->method('getDefaultStoreId')->willReturnCallback(
            static fn (string $code): int => $code === 'third'
                ? 7
                : throw new NoSuchEntityException(new Phrase('No default store view.'))
        );

        $classes = $this->createStub(ParcelClassesInterface::class);
        $classes->method('getAll')->willReturnCallback(
            /** @return list<ParcelClassInterface> */
            static fn (int $storeId): array => match ($storeId) {
                0 => [new ParcelClass('Everywhere', 1.0, 1.0, 1.0)],
                7 => [new ParcelClass('Third website', 1.0, 1.0, 1.0)],
                default => [],
            }
        );

        return new DefaultParcelClass($classes, $request, $storeManager, $defaultStore);
    }
}
