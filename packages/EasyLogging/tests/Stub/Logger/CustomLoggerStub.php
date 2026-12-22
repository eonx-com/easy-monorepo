<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Stub\Logger;

use Psr\Log\AbstractLogger;
use Stringable;

final class CustomLoggerStub extends AbstractLogger
{
    public function __construct(
        public readonly string $name,
    ) {}

    public function log(mixed $level, string|Stringable $message, array $context = []): void {}
}
