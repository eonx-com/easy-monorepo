<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\Registry;

use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use EonX\EasyLock\Tests\Stub\Lock\LockStub;
use EonX\EasyLock\Tests\Stub\Logger\LoggerStub;
use EonX\EasyLock\Tests\Stub\Logger\ThrowingLoggerStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use Psr\Log\LogLevel;

final class AcquiredLockRegistryTest extends AbstractUnitTestCase
{
    public function testRefreshAllLogsFailureAndRefreshesOtherLocks(): void
    {
        $logger = new LoggerStub();
        $registry = new AcquiredLockRegistry($logger);
        $failingLock = new LockStub(failOnRefresh: true);
        $lock = new LockStub();
        $registry->add($failingLock, 'failing-resource');
        $registry->add($lock, 'some-resource');

        $registry->refreshAll();

        self::assertSame(1, $failingLock->getRefreshCallCount());
        self::assertSame(1, $lock->getRefreshCallCount());
        $records = $logger->getRecords();
        self::assertCount(1, $records);
        self::assertSame(LogLevel::WARNING, $records[0]['level']);
        self::assertSame('failing-resource', $records[0]['context']['resource']);
        self::assertSame('Refresh failed', $records[0]['context']['error']);
    }

    public function testRefreshAllRefreshesOnlyLocksInRegistry(): void
    {
        $registry = new AcquiredLockRegistry();
        $lock = new LockStub();
        $removedLock = new LockStub();
        $registry->add($lock, 'some-resource');
        $registry->add($removedLock, 'removed-resource');
        $registry->remove($removedLock);

        $registry->refreshAll();

        self::assertSame(1, $lock->getRefreshCallCount());
        self::assertSame(0, $removedLock->getRefreshCallCount());
    }

    public function testRefreshAllRefreshesOtherLocksWhenLoggerFails(): void
    {
        $registry = new AcquiredLockRegistry(new ThrowingLoggerStub());
        $failingLock = new LockStub(failOnRefresh: true);
        $lock = new LockStub();
        $registry->add($failingLock, 'failing-resource');
        $registry->add($lock, 'some-resource');

        $registry->refreshAll();

        self::assertSame(1, $failingLock->getRefreshCallCount());
        self::assertSame(1, $lock->getRefreshCallCount());
    }
}
