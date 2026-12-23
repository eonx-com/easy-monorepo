<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Logger;

use Psr\Log\AbstractLogger;
use Stringable;

final class LoggerStub extends AbstractLogger
{
    /**
     * @var list<array>
     */
    private array $records = [];

    /**
     * @return list<array>
     */
    public function getErrorHandlerRecords(): array
    {
        return \array_values(\array_filter(
            $this->records,
            static fn(array $record): bool => isset($record['context']['exception_reported_by_error_handler'])
        ));
    }

    /**
     * @return list<array>
     */
    public function getRecords(): array
    {
        return $this->records;
    }

    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'level' => $level,
            'message' => (string) $message,
            'context' => $context,
        ];
    }
}
