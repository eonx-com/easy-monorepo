<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;
use EonX\EasyTest\Tests\Fixture\Counter\ResetCounter;
use EonX\EasyTest\Tests\Fixture\Message\DummyMessage;
use EonX\EasyTest\Tests\Fixture\Message\FailingDummyMessage;
use EonX\EasyTest\Tests\Stub\Kernel\MessengerKernelStub;
use PHPUnit\Framework\AssertionFailedError;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Messenger\MessageBusInterface;

final class KernelMessengerAssertionsTraitTest extends KernelTestCase
{
    use ClockSensitiveTrait;
    use MessengerAssertionsTrait;

    public function testAssertCountOfMessagesSentToFailedTransportFails(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Failed asserting that actual size 0 matches expected size 1.');

        self::assertCountOfMessagesSentToFailedTransport(1);
    }

    public function testConsumeAsyncMessagesResetsServices(): void
    {
        $resetCounter = self::getContainer()->get(ResetCounter::class);
        self::getContainer()->get(MessageBusInterface::class)->dispatch(new DummyMessage());

        self::consumeAsyncMessages();

        self::assertGreaterThan(0, $resetCounter->getCount());
    }

    public function testItAcceptsABareClassThrownByEveryRetry(): void
    {
        self::mockTime('2035-01-01 00:00:00');
        self::getContainer()->get(MessageBusInterface::class)->dispatch(new FailingDummyMessage());

        self::consumeAsyncMessages([RuntimeException::class]);

        self::assertCountOfMessagesSentToAsyncTransport(2, FailingDummyMessage::class);
    }

    public function testItConsumesMessagesWithoutDeprecations(): void
    {
        self::mockTime('2035-01-01 00:00:00');
        self::bootKernel();
        /** @var \Symfony\Component\Messenger\MessageBusInterface $messageBus */
        $messageBus = self::getContainer()->get(MessageBusInterface::class);
        $messageBus->dispatch(new DummyMessage());
        $messageBus->dispatch(new FailingDummyMessage());
        $deprecations = [];
        $previousErrorHandler = null;
        $previousErrorHandler = \set_error_handler(static function (
            int $errno,
            string $errstr,
            string $errfile,
            int $errline,
        ) use (
            &$deprecations,
            &$previousErrorHandler,
        ): bool {
            if ($errno === \E_USER_DEPRECATED) {
                $deprecations[] = $errstr;

                return true;
            }

            return $previousErrorHandler !== null
                && $previousErrorHandler($errno, $errstr, $errfile, $errline) !== false;
        });

        try {
            self::consumeAsyncMessages([[RuntimeException::class => 0], [RuntimeException::class => 0]], [1.0]);
        } finally {
            \restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertCountOfMessagesSentToAsyncTransport(3);
        self::assertCountOfMessagesSentToAsyncTransport(1, DummyMessage::class);
        self::assertCountOfMessagesSentToFailedTransport(0, DummyMessage::class);
        self::assertCountOfMessagesSentToFailedTransport(1, FailingDummyMessage::class);
    }

    public function testItConsumesMoreMessagesThanTheLimitOfWorkerRuns(): void
    {
        $messageBus = self::getContainer()->get(MessageBusInterface::class);

        for ($i = 0; $i < 101; $i++) {
            $messageBus->dispatch(new DummyMessage());
        }

        self::consumeAsyncMessages();

        self::assertCount(101, self::getTransport('async')->getAcknowledged());
    }

    protected static function getKernelClass(): string
    {
        return MessengerKernelStub::class;
    }
}
