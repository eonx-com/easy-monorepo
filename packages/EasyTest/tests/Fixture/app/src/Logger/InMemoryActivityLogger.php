<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\App\Logger;

use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\Common\Logger\ActivityLoggerInterface;

final class InMemoryActivityLogger implements ActivityLoggerInterface
{
    /**
     * @var array<array{action: \EonX\EasyActivity\Common\Enum\ActivityAction|string, object: object, changeSet: array}>
     */
    private array $entries = [];

    public function addActivityLogEntry(ActivityAction|string $action, object $object, array $changeSet): void
    {
        $this->entries[] = [
            'action' => $action,
            'object' => $object,
            'changeSet' => $changeSet,
        ];
    }

    /**
     * @return array<array{action: \EonX\EasyActivity\Common\Enum\ActivityAction|string, object: object, changeSet: array}>
     */
    public function getEntries(): array
    {
        return $this->entries;
    }
}
