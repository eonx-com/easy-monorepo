<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\ValueObject;

use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;

final class LockDataTest extends AbstractUnitTestCase
{
    public function testBlockingAndDeadlineHaveDefaultsWhenSerializedDataDoesNotContainThem(): void
    {
        $serialized = \serialize(new LockData('test', 1.0, true));
        $blockingProperty = \serialize("\0" . LockData::class . "\0blocking") . \serialize(false);
        $deadlineProperty = \serialize("\0" . LockData::class . "\0deadline") . \serialize(null);
        $oldSerialized = \str_replace(
            [$blockingProperty, $deadlineProperty, '":5:{'],
            ['', '', '":3:{'],
            $serialized
        );

        $lockData = \unserialize($oldSerialized, ['allowed_classes' => [LockData::class]]);

        self::assertStringNotContainsString('blocking', $oldSerialized);
        self::assertStringNotContainsString('deadline', $oldSerialized);
        self::assertInstanceOf(LockData::class, $lockData);
        self::assertSame('test', $lockData->getResource());
        self::assertFalse($lockData->isBlocking());
        self::assertNull($lockData->getDeadline());
    }

    public function testBlockingIsDisabledByDefault(): void
    {
        self::assertFalse(new LockData('test')->isBlocking());
        self::assertFalse(LockData::create('test')->isBlocking());
    }

    public function testCreateWithBlocking(): void
    {
        self::assertTrue(LockData::create('test', blocking: true)->isBlocking());
    }

    public function testCreateWithDeadline(): void
    {
        self::assertNull(LockData::create('test')->getDeadline());
        self::assertSame(10.0, LockData::create('test', deadline: 10.0)->getDeadline());
    }

    public function testUpdate(): void
    {
        $lockData = new LockData('test', 1.0, true, true, 10.0);
        $lockData->update('test2', 2.0);

        self::assertEquals('test2', $lockData->getResource());
        self::assertEquals(2.0, $lockData->getTtl());
        self::assertTrue($lockData->shouldRetry());
        self::assertTrue($lockData->isBlocking());
        self::assertSame(10.0, $lockData->getDeadline());
    }

    public function testUpdateChangesBlocking(): void
    {
        $lockData = new LockData('test');

        $lockData->update(blocking: true);
        self::assertTrue($lockData->isBlocking());

        $lockData->update(blocking: false);
        self::assertFalse($lockData->isBlocking());
    }

    public function testUpdateChangesDeadline(): void
    {
        $lockData = new LockData('test');

        $lockData->update(deadline: 20.0);

        self::assertSame(20.0, $lockData->getDeadline());
    }
}
