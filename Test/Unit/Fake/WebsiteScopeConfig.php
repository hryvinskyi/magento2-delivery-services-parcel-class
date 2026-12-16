<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Settings a test states per website; a read at any other scope finds nothing
 */
class WebsiteScopeConfig implements ScopeConfigInterface
{
    /**
     * @param array<string, array<string, string>> $values Website code => path => stored value
     */
    public function __construct(
        private readonly array $values
    ) {
    }

    /**
     * @inheritDoc
     *
     * @param string $path
     * @param string $scopeType
     * @param null|int|string|\Magento\Framework\App\ScopeInterface $scopeCode
     * @return string|null
     */
    public function getValue($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        if ($scopeType !== ScopeInterface::SCOPE_WEBSITES || !is_string($scopeCode)) {
            return null;
        }

        return $this->values[$scopeCode][$path] ?? null;
    }

    /**
     * @inheritDoc
     *
     * @param string $path
     * @param string $scopeType
     * @param null|int|string|\Magento\Framework\App\ScopeInterface $scopeCode
     * @return bool
     */
    public function isSetFlag($path, $scopeType = ScopeConfigInterface::SCOPE_TYPE_DEFAULT, $scopeCode = null)
    {
        return (bool) $this->getValue($path, $scopeType, $scopeCode);
    }
}
