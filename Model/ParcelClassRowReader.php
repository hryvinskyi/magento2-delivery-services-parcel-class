<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model;

use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterface;
use Hryvinskyi\DeliveryServicesParcelClass\Api\Data\ParcelClassInterfaceFactory;
use Hryvinskyi\DeliveryServicesParcelClass\Model\Exception\InvalidParcelClassException;

/**
 * Reads the rows of the parcel classes setting into classes, keeping the ones that are refused apart
 *
 * A saved row and a posted one are read the same way, so what the admin accepts is what the checkout uses. Rows are
 * counted from 1 in the order they are listed, whatever their keys.
 */
class ParcelClassRowReader
{
    public const string COLUMN_CODE = 'code';
    public const string COLUMN_LENGTH = 'length';
    public const string COLUMN_WIDTH = 'width';
    public const string COLUMN_HEIGHT = 'height';

    /**
     * @param ParcelClassInterfaceFactory $parcelClassFactory
     * @param ParcelClassCodeKey $codeKey
     */
    public function __construct(
        private readonly ParcelClassInterfaceFactory $parcelClassFactory,
        private readonly ParcelClassCodeKey $codeKey
    ) {
    }

    /**
     * Read rows into classes
     *
     * @param array<array-key,mixed> $rows
     * @return array{classes: array<string, ParcelClassInterface>, refused: array<int, InvalidParcelClassException>}
     *     The classes by the key of their code, in the order of the rows, and the refusals by row number
     */
    public function read(array $rows): array
    {
        $classes = [];
        $refused = [];
        foreach (array_values($rows) as $index => $row) {
            try {
                $class = $this->parcelClass(is_array($row) ? $row : []);
                $key = $this->codeKey->from($class->getCode());
                if (isset($classes[$key])) {
                    throw new InvalidParcelClassException(
                        ParcelClassRefusal::DuplicateCode,
                        $class->getCode(),
                        sprintf('Parcel class "%s" is already listed in an earlier row.', $class->getCode())
                    );
                }
                $classes[$key] = $class;
            } catch (InvalidParcelClassException $exception) {
                $refused[$index + 1] = $exception;
            }
        }

        return ['classes' => $classes, 'refused' => $refused];
    }

    /**
     * Create the class a row describes
     *
     * @param array<array-key,mixed> $row
     * @return ParcelClassInterface
     * @throws InvalidParcelClassException
     */
    private function parcelClass(array $row): ParcelClassInterface
    {
        $code = $row[self::COLUMN_CODE] ?? '';

        return $this->parcelClassFactory->create([
            'code' => is_scalar($code) ? trim((string) $code) : '',
            'lengthCm' => $this->centimetres($row[self::COLUMN_LENGTH] ?? null),
            'widthCm' => $this->centimetres($row[self::COLUMN_WIDTH] ?? null),
            'heightCm' => $this->centimetres($row[self::COLUMN_HEIGHT] ?? null),
        ]);
    }

    /**
     * Read a side
     *
     * @param mixed $cell
     * @return float Zero, which no box accepts, when the cell holds no number
     */
    private function centimetres(mixed $cell): float
    {
        return is_numeric($cell) ? (float) $cell : 0.0;
    }
}
