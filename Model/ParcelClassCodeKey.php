<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model;

/**
 * Decides when two spellings are the same parcel class code: letter case and the spaces around a code do not count
 */
class ParcelClassCodeKey
{
    /**
     * Get the key that all spellings of a code share
     *
     * @param string $code
     * @return string Empty for a blank code
     */
    public function from(string $code): string
    {
        return mb_strtolower(trim($code), 'UTF-8');
    }
}
