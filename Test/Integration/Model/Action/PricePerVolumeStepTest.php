<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Integration\Model\Action;

use Hryvinskyi\DeliveryServicesApi\Api\CatalogueImportInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Data\ActionInterfaceFactory;
use Hryvinskyi\DeliveryServicesApi\Api\Data\CatalogueInterfaceFactory;
use Hryvinskyi\DeliveryServicesApi\Api\Data\RuleInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Data\RuleInterfaceFactory;
use Hryvinskyi\DeliveryServicesApi\Api\Data\ServiceInterface;
use Hryvinskyi\DeliveryServicesApi\Api\Data\ServiceInterfaceFactory;
use Hryvinskyi\DeliveryServicesApi\Api\DeliveryCarrierInterface;
use Magento\Catalog\Model\ProductFactory;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\Quote\Model\Quote\Address\RateRequest;
use Magento\Quote\Model\Quote\Address\RateRequestFactory;
use Magento\Quote\Model\Quote\Address\RateResult\Method;
use Magento\Quote\Model\Quote\ItemFactory;
use Magento\Quote\Model\QuoteFactory;
use Magento\Shipping\Model\Carrier\CarrierInterface;
use Magento\Shipping\Model\CarrierFactory;
use Magento\Shipping\Model\Rate\Result;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A stored rule with the action `price_per_volume_step` prices a basket through the carrier the checkout asks
 *
 * The catalogue's writer owns its transaction, so the test runs without the framework's isolation transaction. It
 * writes under its own source and removes its entries with an empty replace.
 *
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 */
class PricePerVolumeStepTest extends TestCase
{
    private const string SOURCE = 'it_volume_step';
    private const string SERVICE = 'it_volume_step_service';
    private const string STORE = 'default';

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
     * Remove the test's catalogue entries
     *
     * @return void
     */
    protected function tearDown(): void
    {
        $connection = $this->resolve(ResourceConnection::class)->getConnection();
        while ((int) $connection->getTransactionLevel() > 0) {
            $connection->rollBack();
        }
        $this->import([], []);
    }

    /**
     * Five boxes of 6,000 cm3 fill two steps of 12,000 cm3 and start a third
     *
     * @return void
     */
    public function testABasketIsPricedByItsStartedVolumeSteps(): void
    {
        $storeManager = $this->resolve(StoreManagerInterface::class);
        $store = $storeManager->getStore(self::STORE);
        $websiteCode = (string) $storeManager->getWebsite((int) $store->getWebsiteId())->getCode();
        $storeId = (int) $store->getId();
        $this->configure(ScopeInterface::SCOPE_STORES, self::STORE, ['active' => '1']);
        $this->configure(ScopeInterface::SCOPE_WEBSITES, $websiteCode, [
            'parcel_class_attribute' => 'manufacturer',
            'parcel_classes' => '{"_1":{"code":"It box","length":"30","width":"20","height":"10"}}',
            'parcel_class_default' => 'It box',
        ]);
        $this->import([$this->service($websiteCode)], [$this->rule()]);

        $carrier = $this->resolve(CarrierFactory::class)->create(DeliveryCarrierInterface::CODE, $storeId);
        self::assertInstanceOf(CarrierInterface::class, $carrier);
        $result = $carrier->collectRates($this->rateRequest($storeId, 5));

        self::assertInstanceOf(Result::class, $result);
        $rates = $result->getAllRates();
        self::assertIsArray($rates);
        $prices = [];
        foreach ($rates as $rate) {
            self::assertInstanceOf(Method::class, $rate);
            if ($rate->getData('method') === self::SERVICE) {
                $prices[] = $rate->getData('price');
            }
        }
        self::assertCount(1, $prices);
        self::assertEqualsWithDelta(13.5, $prices[0], 0.0001);
    }

    /**
     * Build the rule under test: 4.50 for each started 12,000 cm3
     *
     * @return RuleInterface
     */
    private function rule(): RuleInterface
    {
        return $this->resolve(RuleInterfaceFactory::class)->create()
            ->setCode('it_volume_step_price')
            ->setName('Price per started volume')
            ->setIsActive(true)
            ->setPriority(10)
            ->setStopProcessing(false)
            ->setServiceCodes([self::SERVICE])
            ->setConditions([])
            ->setAction(
                $this->resolve(ActionInterfaceFactory::class)->create()
                    ->setType('price_per_volume_step')
                    ->setAmount(4.5)
                    ->setThreshold(12000.0)
            );
    }

    /**
     * Build a service offered every day, whose own price is not the rule's
     *
     * @param string $websiteCode
     * @return ServiceInterface
     */
    private function service(string $websiteCode): ServiceInterface
    {
        return $this->resolve(ServiceInterfaceFactory::class)->create()
            ->setCode(self::SERVICE)
            ->setName('Volume step probe')
            ->setTitle('Volume step probe')
            ->setIsActive(true)
            ->setSortOrder(1)
            ->setWebsiteCodes([$websiteCode])
            ->setCustomerGroupCodes([])
            ->setZoneCodes([])
            ->setCutoffTime('23:59')
            ->setDispatchWeekdays([1, 2, 3, 4, 5, 6, 7])
            ->setDeliveryWeekdays([1, 2, 3, 4, 5, 6, 7])
            ->setTransitDays(1)
            ->setDispatchCalendarCodes([])
            ->setDeliveryCalendarCodes([])
            ->setMaxDaysAhead(null)
            ->setBasePrice(4.99)
            ->setVolumetricDivisor(null);
    }

    /**
     * Write the test's catalogue in place of what it wrote before
     *
     * @param list<ServiceInterface> $services
     * @param list<RuleInterface> $rules
     * @return void
     */
    private function import(array $services, array $rules): void
    {
        $catalogue = $this->resolve(CatalogueInterfaceFactory::class)->create()
            ->setServices($services)
            ->setRules($rules)
            ->setZones([])
            ->setCalendars([]);
        $this->resolve(CatalogueImportInterface::class)
            ->import($catalogue, self::SOURCE, CatalogueImportInterface::MODE_REPLACE);
    }

    /**
     * Build the rate request a quote address of the store sends for a product without a parcel class of its own
     *
     * @param int $storeId
     * @param int $qty
     * @return RateRequest
     */
    private function rateRequest(int $storeId, int $qty): RateRequest
    {
        $quote = $this->resolve(QuoteFactory::class)->create();
        $quote->setData('store_id', $storeId);
        $product = $this->resolve(ProductFactory::class)->create();
        $product->setData(['entity_id' => 987002, 'type_id' => 'simple', 'sku' => 'it-volume-step']);
        $item = $this->resolve(ItemFactory::class)->create();
        $item->setQuote($quote);
        $item->addData([
            'product' => $product,
            'product_id' => 987002,
            'sku' => 'it-volume-step',
            'qty' => $qty,
            'weight' => 1.0,
            'base_row_total' => 20.0,
        ]);

        $request = $this->resolve(RateRequestFactory::class)->create();
        $request->addData([
            'all_items' => [$item],
            'store_id' => $storeId,
            'dest_country_id' => 'XX',
        ]);

        return $request;
    }

    /**
     * Set fields of the carrier's group for a scope
     *
     * @param string $scope
     * @param string $scopeCode
     * @param array<string, string> $fields
     * @return void
     */
    private function configure(string $scope, string $scopeCode, array $fields): void
    {
        $config = $this->resolve(MutableScopeConfigInterface::class);
        foreach ($fields as $field => $value) {
            $config->setValue(
                'carriers/' . DeliveryCarrierInterface::CODE . '/' . $field,
                $value,
                $scope,
                $scopeCode
            );
        }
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
