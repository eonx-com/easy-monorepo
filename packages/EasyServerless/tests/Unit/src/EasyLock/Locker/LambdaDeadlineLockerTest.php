<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\EasyLock\Locker;

use EonX\EasyLock\Common\ValueObject\LockData;
use EonX\EasyServerless\EasyLock\Locker\LambdaDeadlineLocker;
use EonX\EasyServerless\Tests\Stub\Locker\LockerStub;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class LambdaDeadlineLockerTest extends AbstractUnitTestCase
{
    /**
     * "Now" is read once by the test and once by the locker
     */
    private const float TTL_DELTA_SECONDS = 0.5;

    private bool $hadInvocationContext = false;

    private mixed $originalInvocationContext = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hadInvocationContext = \array_key_exists('LAMBDA_INVOCATION_CONTEXT', $_SERVER);
        $this->originalInvocationContext = $_SERVER['LAMBDA_INVOCATION_CONTEXT'] ?? null;
    }

    protected function tearDown(): void
    {
        unset($_SERVER['LAMBDA_INVOCATION_CONTEXT']);

        if ($this->hadInvocationContext) {
            $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = $this->originalInvocationContext;
        }

        parent::tearDown();
    }

    /**
     * @see testProcessWithLockDoesNotChangeLockDataWithoutDeadline
     */
    public static function provideInvocationContextWithoutDeadline(): iterable
    {
        yield 'invocation context absent' => [null];
        yield 'deadline absent' => [[]];
        yield 'deadline 0' => [['deadlineMs' => 0]];
    }

    /**
     * @see testProcessWithLockLimitsTtl
     */
    public static function provideTtlData(): iterable
    {
        yield 'ttl null, long remaining time: default ttl' => [null, 900, 5, LockData::DEFAULT_TTL];
        yield 'ttl longer than remaining time plus margin: limited' => [7200.0, 300, 5, 305.0];
        yield 'ttl shorter than remaining time plus margin: not changed' => [60.0, 300, 5, 60.0];
        yield 'ttl null, short remaining time: limited' => [null, 100, 5, 105.0];
        yield 'margin 0: limited to remaining time' => [7200.0, 120, 0, 120.0];
        yield 'deadline in the past: minimum ttl' => [7200.0, -10, 5, 1.0];
        yield 'ttl shorter than 1 second: minimum ttl' => [0.1, 300, 5, 1.0];
    }

    public function testCreateLockPassesArgumentsAndResultThrough(): void
    {
        $this->setDeadline(10);
        $decorated = new LockerStub();
        $sut = new LambdaDeadlineLocker($decorated);

        $lock = $sut->createLock('resource', 7200.0);

        self::assertSame([['resource' => 'resource', 'ttl' => 7200.0]], $decorated->getCreateLockCalls());
        self::assertSame([$lock], $decorated->getCreatedLocks());
    }

    #[DataProvider('provideInvocationContextWithoutDeadline')]
    public function testProcessWithLockDoesNotChangeLockDataWithoutDeadline(?array $invocationContext): void
    {
        unset($_SERVER['LAMBDA_INVOCATION_CONTEXT']);

        if ($invocationContext !== null) {
            $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = \json_encode($invocationContext, \JSON_THROW_ON_ERROR);
        }

        $decorated = new LockerStub();
        $lockData = LockData::create('resource', 7200.0);
        $sut = new LambdaDeadlineLocker($decorated);

        $sut->processWithLock($lockData, static fn(): bool => true);

        self::assertCount(1, $decorated->getReceivedLockData());
        self::assertSame($lockData, $decorated->getReceivedLockData()[0]);
    }

    public function testProcessWithLockDoesNotChangeOriginalLockData(): void
    {
        $this->setDeadline(100);
        $decorated = new LockerStub();
        $lockData = LockData::create('resource', 7200.0, true);
        $sut = new LambdaDeadlineLocker($decorated);

        $sut->processWithLock($lockData, static fn(): bool => true);
        $sut->processWithLock($lockData, static fn(): bool => true);

        self::assertSame('resource', $lockData->getResource());
        self::assertSame(7200.0, $lockData->getTtl());
        self::assertTrue($lockData->shouldRetry());
        self::assertCount(2, $decorated->getReceivedLockData());
        self::assertNotSame($decorated->getReceivedLockData()[0], $decorated->getReceivedLockData()[1]);
    }

    public function testProcessWithLockKeepsEarlierDeadline(): void
    {
        $this->setDeadline(100);
        $decorated = new LockerStub();
        $deadline = \microtime(true) + 10;
        $sut = new LambdaDeadlineLocker($decorated);

        $sut->processWithLock(LockData::create('resource', deadline: $deadline), static fn(): bool => true);

        $receivedLockData = $decorated->getReceivedLockData()[0];
        self::assertSame($deadline, $receivedLockData->getDeadline());
        self::assertEqualsWithDelta(10.0, $receivedLockData->getTtl(), self::TTL_DELTA_SECONDS);
    }

    public function testProcessWithLockKeepsResourceRetryAndBlocking(): void
    {
        $this->setDeadline(100);
        $decorated = new LockerStub();
        $sut = new LambdaDeadlineLocker($decorated);

        $sut->processWithLock(LockData::create('resource-1', 7200.0, true, false), static fn(): bool => true);
        $sut->processWithLock(LockData::create('resource-2', 7200.0, false, true), static fn(): bool => true);

        $receivedLockData = $decorated->getReceivedLockData();
        self::assertSame('resource-1', $receivedLockData[0]->getResource());
        self::assertTrue($receivedLockData[0]->shouldRetry());
        self::assertFalse($receivedLockData[0]->isBlocking());
        self::assertSame('resource-2', $receivedLockData[1]->getResource());
        self::assertFalse($receivedLockData[1]->shouldRetry());
        self::assertTrue($receivedLockData[1]->isBlocking());
    }

    public function testProcessWithLockLimitsLaterDeadline(): void
    {
        $this->setDeadline(100);
        $decorated = new LockerStub();
        $sut = new LambdaDeadlineLocker($decorated, 5);

        $sut->processWithLock(
            LockData::create('resource', deadline: \microtime(true) + 1000),
            static fn(): bool => true
        );

        $receivedLockData = $decorated->getReceivedLockData()[0];
        self::assertEqualsWithDelta(\microtime(true) + 105, $receivedLockData->getDeadline(), self::TTL_DELTA_SECONDS);
        self::assertEqualsWithDelta(105.0, $receivedLockData->getTtl(), self::TTL_DELTA_SECONDS);
    }

    #[DataProvider('provideTtlData')]
    public function testProcessWithLockLimitsTtl(
        ?float $ttl,
        int $remainingSeconds,
        int $ttlMarginSeconds,
        float $expectedTtl,
    ): void {
        $this->setDeadline($remainingSeconds);
        $decorated = new LockerStub();
        $sut = new LambdaDeadlineLocker($decorated, $ttlMarginSeconds);

        $sut->processWithLock(LockData::create('resource', $ttl), static fn(): bool => true);

        $receivedLockData = $decorated->getReceivedLockData();
        self::assertCount(1, $receivedLockData);
        self::assertEqualsWithDelta($expectedTtl, $receivedLockData[0]->getTtl(), self::TTL_DELTA_SECONDS);
    }

    public function testProcessWithLockPassesDeadlineWithMargin(): void
    {
        $this->setDeadline(100);
        $decorated = new LockerStub();
        $lockData = LockData::create('resource', blocking: true);
        $sut = new LambdaDeadlineLocker($decorated, 5);

        $sut->processWithLock($lockData, static fn(): bool => true);

        self::assertNull($lockData->getDeadline());
        self::assertEqualsWithDelta(
            \microtime(true) + 105,
            $decorated->getReceivedLockData()[0]
                ->getDeadline(),
            self::TTL_DELTA_SECONDS
        );
    }

    public function testProcessWithLockPassesExceptionThrough(): void
    {
        $this->setDeadline(100);
        $sut = new LambdaDeadlineLocker(new LockerStub());
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failure');

        $sut->processWithLock(LockData::create('resource'), static function (): never {
            throw new RuntimeException('Failure');
        });
    }

    public function testProcessWithLockPassesResultThrough(): void
    {
        $this->setDeadline(100);
        $sut = new LambdaDeadlineLocker(new LockerStub());

        $result = $sut->processWithLock(LockData::create('resource'), static fn(): string => 'result');

        self::assertSame('result', $result);
    }

    private function setDeadline(int $remainingSeconds): void
    {
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = \json_encode(
            ['deadlineMs' => (int) (\microtime(true) * 1000) + $remainingSeconds * 1000],
            \JSON_THROW_ON_ERROR
        );
    }
}
