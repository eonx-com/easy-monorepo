<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Messenger\Message;

use Carbon\CarbonImmutable;
use EonX\EasyActivity\Common\Entity\ActivityLogEntry;
use EonX\EasyActivity\Messenger\Message\ActivityLogEntryMessage;
use EonX\EasyActivity\Tests\Fixture\App\Entity\ActivityLogEntity;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;

final class ActivityLogEntryMessageTest extends AbstractUnitTestCase
{
    public function testGetLockDataSucceeds(): void
    {
        $logEntry = new ActivityLogEntry()
            ->setSubject(new ActivityLogEntity('some-subject-id', 'some-subject-type', []))
            ->setUpdatedAt(new CarbonImmutable('2025-01-01 00:00:00.123456 UTC'));
        $sut = new ActivityLogEntryMessage($logEntry);

        $result = $sut->getLockData();

        self::assertSame('activity_log_some-subject-id_1735689600.123456', $result->getResource());
        self::assertSame(3600.0, $result->getTtl());
        self::assertFalse($result->shouldRetry());
    }
}
