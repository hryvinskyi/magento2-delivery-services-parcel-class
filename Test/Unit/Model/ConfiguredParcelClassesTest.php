<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Model;

use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake\BuildsParcelClasses;
use Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake\RecordingLogger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The parcel classes of a shop are the boxes its website's setting lists; what cannot be read in it is logged once
 * and never stops the caller
 */
class ConfiguredParcelClassesTest extends TestCase
{
    use BuildsParcelClasses;

    /**
     * The rows are kept the way the admin form posts them: keyed by row id, every cell a string
     *
     * @return void
     */
    public function testTheSmallestVolumeComesFirst(): void
    {
        $classes = $this->parcelClasses($this->parcelClassConfig(['base' => ['parcel_classes' => '{'
            . '"_17_1":{"code":"Long","length":"100","width":"10","height":"10"},'
            . '"_17_2":{"code":"Cube","length":"30","width":"30","height":"30"},'
            . '"_17_3":{"code":"Flat","length":"60","width":"60","height":"0.5"}}']]));

        self::assertSame(['Flat', 'Long', 'Cube'], $this->codes($classes->getAll(1)));
    }

    /**
     * @return void
     */
    public function testEachWebsiteHasItsOwnClasses(): void
    {
        $classes = $this->parcelClasses($this->parcelClassConfig([
            'base' => ['parcel_classes' => '[{"code":"Small","length":10,"width":10,"height":10}]'],
            'second' => ['parcel_classes' => '[{"code":"Large","length":50,"width":50,"height":50}]'],
        ]));

        self::assertSame(['Small'], $this->codes($classes->getAll(1)));
        self::assertSame(['Large'], $this->codes($classes->getAll(2)));
    }

    /**
     * @return void
     */
    public function testAClassIsFoundWhateverTheCaseOfItsCodeAndTheSpacesAroundIt(): void
    {
        $classes = $this->parcelClasses($this->parcelClassConfig([
            'base' => ['parcel_classes' => '[{"code":"Größe-1","length":10,"width":10,"height":10}]'],
        ]));

        self::assertSame('Größe-1', $classes->find(1, ' GRÖßE-1 ')?->getCode());
    }

    /**
     * @param string $brokenRow The second of the three stored rows
     * @return void
     */
    #[DataProvider('brokenRows')]
    public function testABrokenRowIsLeftOutAndLoggedOnce(string $brokenRow): void
    {
        $logger = new RecordingLogger();
        $classes = $this->parcelClasses($this->parcelClassConfig(['base' => ['parcel_classes' => '['
            . '{"code":"Small","length":10,"width":10,"height":10},'
            . $brokenRow . ','
            . '{"code":"Large","length":50,"width":50,"height":50}]']]), $logger);

        $classes->getAll(1);
        $found = $classes->getAll(1);

        self::assertSame(['Small', 'Large'], $this->codes($found));
        self::assertCount(1, $logger->getMessages());
        self::assertStringContainsString('row 2', $logger->getMessages()[0]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function brokenRows(): array
    {
        return [
            'a side that is not a number' => ['{"code":"Medium","length":"20 cm","width":"20","height":"20"}'],
            'no row of cells at all' => ['"Medium"'],
            'a code an earlier row has' => ['{"code":"SMALL","length":20,"width":20,"height":20}'],
        ];
    }

    /**
     * @param string $stored
     * @return void
     */
    #[DataProvider('unreadableSettings')]
    public function testASettingThatCannotBeReadListsNothingAndIsLoggedOnce(string $stored): void
    {
        $logger = new RecordingLogger();
        $classes = $this->parcelClasses($this->parcelClassConfig(['base' => ['parcel_classes' => $stored]]), $logger);

        $classes->getAll(1);

        self::assertSame([], $classes->getAll(1));
        self::assertCount(1, $logger->getMessages());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unreadableSettings(): array
    {
        return [
            'text that is not JSON' => ['[{"code":"Small"'],
            'JSON that is not a list of rows' => ['"Small"'],
        ];
    }

    /**
     * @return void
     */
    public function testAShopThatListsNoClassesIsNotReportedAsBroken(): void
    {
        $logger = new RecordingLogger();
        $classes = $this->parcelClasses($this->parcelClassConfig(['base' => ['parcel_classes' => '']]), $logger);

        self::assertSame([], $classes->getAll(1));
        self::assertSame([], $logger->getMessages());
    }

    /**
     * Get the codes of classes, in order
     *
     * @param list<ParcelClassInterface> $classes
     * @return list<string>
     */
    private function codes(array $classes): array
    {
        return array_map(static fn (ParcelClassInterface $class): string => $class->getCode(), $classes);
    }
}
