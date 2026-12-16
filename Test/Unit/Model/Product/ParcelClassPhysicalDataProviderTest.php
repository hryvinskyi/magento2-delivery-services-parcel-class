<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Model\Product;

use Hryvinskyi\DeliveryServices\Api\Data\ProductPhysicalDataInterface;
use Hryvinskyi\DeliveryServices\Api\Data\ProductPhysicalDataInterfaceFactory;
use Hryvinskyi\DeliveryServices\Model\Product\ProductPhysicalData;
use Hryvinskyi\DeliveryServicesParcelClass\Model\Product\ParcelClassPhysicalDataProvider;
use Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake\BuildsParcelClasses;
use Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake\CataloguePhysicalData;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A product of a parcel class has the sides of the class's box; a product without one has those of the default
 * class, or keeps its own when the shop chose none
 */
class ParcelClassPhysicalDataProviderTest extends TestCase
{
    use BuildsParcelClasses;

    private const int BOXED = 10;
    private const int WITHOUT_CLASS = 11;
    private const int OF_UNLISTED_CLASS = 12;
    private const int UNKNOWN_TO_CATALOGUE = 13;

    private const array WITHOUT_A_LISTED_CLASS = [
        self::WITHOUT_CLASS,
        self::OF_UNLISTED_CLASS,
        self::UNKNOWN_TO_CATALOGUE,
    ];

    private const array SETTINGS = [
        'parcel_class_attribute' => 'box',
        'parcel_classes' => '[{"code":"Small","length":17,"width":11,"height":13},'
            . '{"code":"Large","length":60,"width":40,"height":30}]',
        'parcel_class_default' => '',
    ];

    /**
     * @return void
     */
    public function testTheBoxOfTheClassWinsOverTheProductsOwnSides(): void
    {
        $data = $this->physicalData([]);

        self::assertSame([60.0, 40.0, 30.0], $this->sides($data[self::BOXED] ?? null));
    }

    /**
     * @return void
     */
    public function testAProductInABoxKeepsItsWeightAndTheValuesRulesAskedFor(): void
    {
        $data = $this->physicalData([]);

        self::assertSame(0.4, $data[self::BOXED]->getWeightKg());
        self::assertSame('Red', $data[self::BOXED]->getAttributeValue('color'));
    }

    /**
     * @return void
     */
    public function testAProductWithoutAListedClassCountsAsTheDefaultClass(): void
    {
        $data = $this->physicalData(['parcel_class_default' => 'Small']);

        foreach (self::WITHOUT_A_LISTED_CLASS as $productId) {
            self::assertSame([17.0, 11.0, 13.0], $this->sides($data[$productId] ?? null), 'Product ' . $productId);
        }
    }

    /**
     * @param string $default Stored value of "Products without a parcel class"
     * @return void
     */
    #[DataProvider('defaultsThatNameNoClass')]
    public function testWithoutADefaultClassAProductKeepsWhatIsKnownOfIt(string $default): void
    {
        $data = $this->physicalData(['parcel_class_default' => $default]);

        self::assertSame([1.0, 2.0, 3.0], $this->sides($data[self::WITHOUT_CLASS] ?? null));
        self::assertSame([4.0, null, null], $this->sides($data[self::OF_UNLISTED_CLASS] ?? null));
        self::assertArrayNotHasKey(self::UNKNOWN_TO_CATALOGUE, $data);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function defaultsThatNameNoClass(): array
    {
        return [
            'no default class chosen' => [''],
            'a class that is no longer listed' => ['Medium'],
        ];
    }

    /**
     * @param array<string, string> $settings
     * @return void
     */
    #[DataProvider('unfinishedSettings')]
    public function testNothingChangesUntilBothTheBoxesAndTheAttributeAreSet(array $settings): void
    {
        $data = $this->physicalData($settings + ['parcel_class_default' => 'Small']);

        self::assertSame([7.0, 8.0, 9.0], $this->sides($data[self::BOXED] ?? null));
        self::assertSame([1.0, 2.0, 3.0], $this->sides($data[self::WITHOUT_CLASS] ?? null));
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function unfinishedSettings(): array
    {
        return [
            'no attribute chosen' => [['parcel_class_attribute' => '']],
            'no boxes listed' => [['parcel_classes' => '[]']],
        ];
    }

    /**
     * Read the physical data of the test's products, with the value of `color` asked for
     *
     * @param array<string, string> $settings Settings that differ from the usual ones
     * @return array<int, ProductPhysicalDataInterface>
     */
    private function physicalData(array $settings): array
    {
        $config = $this->parcelClassConfig(['base' => $settings + self::SETTINGS]);
        $factory = $this->createStub(ProductPhysicalDataInterfaceFactory::class);
        $factory->method('create')->willReturnCallback($this->createPhysicalData(...));
        $provider = new ParcelClassPhysicalDataProvider(
            new CataloguePhysicalData([
                self::BOXED => [
                    'weight' => 0.4,
                    'sides' => [7.0, 8.0, 9.0],
                    'attributes' => ['box' => 'Large', 'color' => 'Red'],
                ],
                self::WITHOUT_CLASS => ['weight' => null, 'sides' => [1.0, 2.0, 3.0], 'attributes' => []],
                self::OF_UNLISTED_CLASS => [
                    'weight' => null,
                    'sides' => [4.0, null, null],
                    'attributes' => ['box' => 'Pallet'],
                ],
            ]),
            $this->parcelClasses($config),
            $config,
            $factory
        );

        return $provider->get(1, [self::BOXED, ...self::WITHOUT_A_LISTED_CLASS], ['color']);
    }

    /**
     * Create physical data the way the generated factory does: from the constructor arguments by name
     *
     * @param array{weightKg: float|null, lengthCm: float|null, widthCm: float|null, heightCm: float|null,
     *     attributeValues: array<string,string|null>} $data
     * @return ProductPhysicalData
     */
    private function createPhysicalData(array $data): ProductPhysicalData
    {
        return new ProductPhysicalData(...$data);
    }

    /**
     * Get the length, width and height of a product
     *
     * @param ProductPhysicalDataInterface|null $data
     * @return array{float|null, float|null, float|null}|null Null when the product is not in the answer
     */
    private function sides(?ProductPhysicalDataInterface $data): ?array
    {
        return $data === null ? null : [$data->getLengthCm(), $data->getWidthCm(), $data->getHeightCm()];
    }
}
