<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\ValueObject;

use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;

final class LockDataTest extends AbstractUnitTestCase
{
    public function testBlockingIsDisabledByDefault(): void
    {
        self::assertFalse(new LockData('test')->isBlocking());
        self::assertFalse(LockData::create('test')->isBlocking());
    }

    public function testBlockingIsDisabledWhenSerializedDataDoesNotContainIt(): void
    {
        $serialized = \serialize(new LockData('test', 1.0, true));
        $blockingProperty = \serialize("\0" . LockData::class . "\0blocking") . \serialize(false);
        $oldSerialized = \str_replace([$blockingProperty, '":4:{'], ['', '":3:{'], $serialized);

        $lockData = \unserialize($oldSerialized, ['allowed_classes' => [LockData::class]]);

        self::assertStringNotContainsString('blocking', $oldSerialized);
        self::assertInstanceOf(LockData::class, $lockData);
        self::assertSame('test', $lockData->getResource());
        self::assertFalse($lockData->isBlocking());
    }

    public function testCreateWithBlocking(): void
    {
        self::assertTrue(LockData::create('test', blocking: true)->isBlocking());
    }

    public function testUpdate(): void
    {
        $lockData = new LockData('test', 1.0, true, true);
        $lockData->update('test2', 2.0);

        self::assertEquals('test2', $lockData->getResource());
        self::assertEquals(2.0, $lockData->getTtl());
        self::assertTrue($lockData->shouldRetry());
        self::assertTrue($lockData->isBlocking());
    }

    public function testUpdateChangesBlocking(): void
    {
        $lockData = new LockData('test');

        $lockData->update(blocking: true);
        self::assertTrue($lockData->isBlocking());

        $lockData->update(blocking: false);
        self::assertFalse($lockData->isBlocking());
    }
}
