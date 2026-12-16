<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Block\Adminhtml\Form\Field;

use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClassRowReader;
use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

/**
 * The table of the parcel classes setting: one row per box, with its code and its sides in centimetres
 */
class ParcelClasses extends AbstractFieldArray
{
    private const string SIDE_CLASSES = 'input-text required-entry validate-number validate-greater-than-zero';

    /**
     * Set the columns and the button
     *
     * @return void
     */
    protected function _prepareToRender()
    {
        $this->addColumn(ParcelClassRowReader::COLUMN_CODE, [
            'label' => __('Code'),
            'class' => 'input-text required-entry',
        ]);
        $this->addColumn(ParcelClassRowReader::COLUMN_LENGTH, [
            'label' => __('Length, cm'),
            'class' => self::SIDE_CLASSES,
        ]);
        $this->addColumn(ParcelClassRowReader::COLUMN_WIDTH, [
            'label' => __('Width, cm'),
            'class' => self::SIDE_CLASSES,
        ]);
        $this->addColumn(ParcelClassRowReader::COLUMN_HEIGHT, [
            'label' => __('Height, cm'),
            'class' => self::SIDE_CLASSES,
        ]);
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add a parcel class')->render();
    }
}
