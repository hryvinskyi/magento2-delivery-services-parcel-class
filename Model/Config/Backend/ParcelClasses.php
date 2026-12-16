<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model\Config\Backend;

use Hryvinskyi\DeliveryServicesParcelClass\Model\Exception\InvalidParcelClassException;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClassRefusal;
use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClassRowReader;
use Magento\Config\Model\Config\Backend\Serialized\ArraySerialized;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Phrase;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Backend model of the parcel classes setting: saves the rows only when the checkout could use every one of them
 */
class ParcelClasses extends ArraySerialized
{
    /**
     * Key under which the admin form posts the marker of an empty table
     */
    private const string EMPTY_TABLE_KEY = '__empty';

    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param ParcelClassRowReader $rowReader
     * @param AbstractResource|null $resource
     * @param AbstractDb<\Magento\Framework\DataObject>|null $resourceCollection
     * @param array<string,mixed> $data
     * @param Json|null $serializer
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        private readonly ParcelClassRowReader $rowReader,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = [],
        ?Json $serializer = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $config,
            $cacheTypeList,
            $resource,
            $resourceCollection,
            $data,
            $serializer
        );
    }

    /**
     * Refuse the rows when one of them is no parcel class, naming the first such row
     *
     * @return $this
     * @throws LocalizedException
     */
    public function beforeSave()
    {
        $value = $this->getData('value');
        if (is_array($value)) {
            $rows = array_diff_key($value, [self::EMPTY_TABLE_KEY => true]);
            foreach ($this->rowReader->read($rows)['refused'] as $number => $refusal) {
                throw new LocalizedException($this->wording($number, $refusal), $refusal);
            }
        }

        return parent::beforeSave();
    }

    /**
     * Word a refusal for the administrator
     *
     * @param int $number Number of the row, from 1
     * @param InvalidParcelClassException $refusal
     * @return Phrase
     */
    private function wording(int $number, InvalidParcelClassException $refusal): Phrase
    {
        return match ($refusal->getReason()) {
            ParcelClassRefusal::BlankCode => __('Row %1: enter the code of the parcel class.', $number),
            ParcelClassRefusal::SideNotAboveZero => __(
                'Row %1: enter the length, width and height of "%2" in centimetres, each a number above zero, '
                . 'for example 17 or 12.5.',
                $number,
                $refusal->getClassCode()
            ),
            ParcelClassRefusal::DuplicateCode => __(
                'Row %1: the parcel class "%2" is already listed in an earlier row.',
                $number,
                $refusal->getClassCode()
            ),
        };
    }
}
