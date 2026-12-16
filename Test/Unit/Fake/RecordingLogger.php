<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\DeliveryServicesParcelClass\Test\Unit\Fake;

use Psr\Log\AbstractLogger;

/**
 * A logger that keeps every message it is given
 */
class RecordingLogger extends AbstractLogger
{
    /**
     * @var list<string>
     */
    private array $messages = [];

    /**
     * Keep a message
     *
     * @param mixed $level
     * @param string|\Stringable $message
     * @param array<mixed> $context
     * @return void
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->messages[] = (string) $message;
    }

    /**
     * Get every message logged so far, in order
     *
     * @return list<string>
     */
    public function getMessages(): array
    {
        return $this->messages;
    }
}
