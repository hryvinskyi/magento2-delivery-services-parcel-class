<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Model;

use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A parcel class is a box: it has a code and three sides above zero, and its volume follows from its sides
 */
class ParcelClassTest extends TestCase
{
    /**
     * @return void
     */
    public function testTheVolumeIsTheProductOfTheThreeSides(): void
    {
        $class = new ParcelClass('Small', 17.0, 11.0, 12.5);

        self::assertSame(2337.5, $class->getVolumeCm3());
    }

    /**
     * @param string $code
     * @param float $lengthCm
     * @param float $widthCm
     * @param float $heightCm
     * @return void
     */
    #[DataProvider('impossibleBoxes')]
    public function testABoxWithoutACodeOrASideIsRefused(
        string $code,
        float $lengthCm,
        float $widthCm,
        float $heightCm
    ): void {
        $this->expectException(\InvalidArgumentException::class);

        new ParcelClass($code, $lengthCm, $widthCm, $heightCm);
    }

    /**
     * @return array<string, array{string, float, float, float}>
     */
    public static function impossibleBoxes(): array
    {
        return [
            'a blank code' => [' ', 17.0, 11.0, 12.5],
            'a length of zero' => ['Small', 0.0, 11.0, 12.5],
            'a width of zero' => ['Small', 17.0, 0.0, 12.5],
            'a height of zero' => ['Small', 17.0, 11.0, 0.0],
        ];
    }
}
