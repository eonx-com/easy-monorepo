<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Logger;

use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;

final class ThrowingLoggerStub extends AbstractLogger
{
    public function log($level, string|Stringable $message, array $context = []): void
    {
        throw new RuntimeException('Logger failed');
    }
}
