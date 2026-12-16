<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Model\Config\Backend;

use Hryvinskyi\DeliveryServicesParcelClass\Model\Config\Backend\ParcelClasses;
use Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake\BuildsParcelClasses;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The parcel classes are saved only when every row is a box products can ship in
 */
class ParcelClassesTest extends TestCase
{
    use BuildsParcelClasses;

    private const array SMALL = ['code' => 'Small', 'length' => '17', 'width' => '11', 'height' => '12.5'];

    /**
     * @param array<string, string> $row The second of the posted rows
     * @param string $refusal What the administrator reads
     * @return void
     */
    #[DataProvider('refusedRows')]
    public function testARowThatIsNoBoxIsRefusedWithItsReason(array $row, string $refusal): void
    {
        $setting = $this->setting(['_1' => self::SMALL, '_2' => $row, '__empty' => '']);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage($refusal);

        $setting->beforeSave();
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function refusedRows(): array
    {
        return [
            'a blank code' => [
                ['code' => ' ', 'length' => '60', 'width' => '40', 'height' => '30'],
                'Row 2: enter the code of the parcel class.',
            ],
            'a side that is not above zero' => [
                ['code' => 'Large', 'length' => '60', 'width' => '0', 'height' => '30'],
                'Row 2: enter the length, width and height of "Large" in centimetres, each a number above zero, '
                . 'for example 17 or 12.5.',
            ],
            'a code an earlier row has' => [
                ['code' => 'small ', 'length' => '60', 'width' => '40', 'height' => '30'],
                'Row 2: the parcel class "small" is already listed in an earlier row.',
            ],
        ];
    }

    /**
     * @return void
     */
    public function testAcceptedRowsAreStoredAsJsonWithoutTheMarkerOfAnEmptyTable(): void
    {
        $setting = $this->setting(['_1' => self::SMALL, '__empty' => '']);

        $setting->beforeSave();

        self::assertSame(
            '{"_1":{"code":"Small","length":"17","width":"11","height":"12.5"}}',
            $setting->getData('value')
        );
    }

    /**
     * Build the setting holding posted rows
     *
     * @param array<string, array<string, string>|string> $rows
     * @return ParcelClasses
     */
    private function setting(array $rows): ParcelClasses
    {
        $context = $this->createStub(Context::class);
        $context->method('getEventDispatcher')->willReturn($this->createStub(ManagerInterface::class));
        $setting = new ParcelClasses(
            $context,
            $this->createStub(Registry::class),
            $this->createStub(ScopeConfigInterface::class),
            $this->createStub(TypeListInterface::class),
            $this->parcelClassRowReader(),
            null,
            null,
            [],
            new Json()
        );
        $setting->setData('value', $rows);

        return $setting;
    }
}
