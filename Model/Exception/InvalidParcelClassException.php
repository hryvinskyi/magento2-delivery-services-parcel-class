<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Model\Exception;

use Hryvinskyi\DeliveryServicesParcelClass\Model\ParcelClassRefusal;

/**
 * Refuses a parcel class and says why, so that each reader of the refusal can word it
 */
class InvalidParcelClassException extends \InvalidArgumentException
{
    /**
     * @param ParcelClassRefusal $reason
     * @param string $classCode Code of the refused class; empty when it has none
     * @param string $message Wording for the log
     */
    public function __construct(
        private readonly ParcelClassRefusal $reason,
        private readonly string $classCode,
        string $message
    ) {
        parent::__construct($message);
    }

    /**
     * Get the reason of the refusal
     *
     * @return ParcelClassRefusal
     */
    public function getReason(): ParcelClassRefusal
    {
        return $this->reason;
    }

    /**
     * Get the code of the refused class
     *
     * @return string Empty when it has none
     */
    public function getClassCode(): string
    {
        return $this->classCode;
    }
}
