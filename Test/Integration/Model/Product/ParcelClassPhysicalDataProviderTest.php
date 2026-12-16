<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Integration\Model\Product;

use Hryvinskyi\DeliveryServices\Api\ProductPhysicalDataProviderInterface;
use Magento\Catalog\Api\ProductAttributeOptionManagementInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\ProductFactory;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Eav\Api\Data\AttributeOptionInterfaceFactory;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Whoever asks the container for products' physical data gets the box of the class the catalogue stores for them
 *
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class ParcelClassPhysicalDataProviderTest extends TestCase
{
    private const string ATTRIBUTE = 'manufacturer';
    private const string PARCEL_CLASS = 'It parcel class';

    /**
     * @var ObjectManagerInterface
     */
    private ObjectManagerInterface $objectManager;

    /**
     * Get the container
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    /**
     * The class is the admin label of the option the product is saved with
     *
     * @return void
     */
    public function testAProductSavedWithAClassHasTheSidesOfItsBox(): void
    {
        $storeManager = $this->resolve(StoreManagerInterface::class);
        $store = $storeManager->getStore('default');
        $websiteId = (int) $store->getWebsiteId();
        $this->configure((string) $storeManager->getWebsite($websiteId)->getCode(), [
            'parcel_class_attribute' => self::ATTRIBUTE,
            'parcel_classes' => '{"_1":{"code":"' . self::PARCEL_CLASS
                . '","length":"17","width":"11","height":"13"}}',
        ]);
        $productId = $this->productOfClass($websiteId);

        $data = $this->resolve(ProductPhysicalDataProviderInterface::class)
            ->get((int) $store->getId(), [$productId], []);

        self::assertArrayHasKey($productId, $data);
        self::assertSame(
            [17.0, 11.0, 13.0],
            [$data[$productId]->getLengthCm(), $data[$productId]->getWidthCm(), $data[$productId]->getHeightCm()]
        );
    }

    /**
     * Set fields of the carrier's group for a website
     *
     * @param string $websiteCode
     * @param array<string, string> $fields
     * @return void
     */
    private function configure(string $websiteCode, array $fields): void
    {
        $config = $this->resolve(MutableScopeConfigInterface::class);
        foreach ($fields as $field => $value) {
            $config->setValue(
                'carriers/deliveryservices/' . $field,
                $value,
                ScopeInterface::SCOPE_WEBSITES,
                $websiteCode
            );
        }
    }

    /**
     * Save a product whose select attribute names the parcel class
     *
     * @param int $websiteId
     * @return int Product id
     */
    private function productOfClass(int $websiteId): int
    {
        $product = $this->resolve(ProductFactory::class)->create();
        $product->setTypeId('simple')
            ->setAttributeSetId($product->getDefaultAttributeSetId())
            ->setName('Parcel class probe')
            ->setSku('it-parcel-class')
            ->setPrice(10)
            ->setVisibility(4)
            ->setStatus(1)
            ->setWebsiteIds([$websiteId]);
        $product = $this->resolve(ProductRepositoryInterface::class)->save($product);
        self::assertInstanceOf(Product::class, $product);

        $option = $this->resolve(AttributeOptionInterfaceFactory::class)->create();
        $option->setLabel(self::PARCEL_CLASS);
        $optionId = $this->resolve(ProductAttributeOptionManagementInterface::class)->add(self::ATTRIBUTE, $option);
        $product->setData(self::ATTRIBUTE, $optionId);
        $this->resolve(ProductResource::class)->saveAttribute($product, self::ATTRIBUTE);

        return (int) $product->getId();
    }

    /**
     * Get a shared instance from the container, checked against its type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    private function resolve(string $type): object
    {
        $instance = $this->objectManager->get($type);
        self::assertInstanceOf($type, $instance);

        return $instance;
    }
}
