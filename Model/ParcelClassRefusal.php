<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model;

/**
 * Why something is not a parcel class the shop can list
 */
enum ParcelClassRefusal
{
    case BlankCode;
    case SideNotAboveZero;
    case DuplicateCode;
}
