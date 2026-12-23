<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Subscriber;

use EonX\EasyAsync\Common\Exception\InvalidArgumentException;
use EonX\EasyAsync\Messenger\Subscriber\StopWorkerOnMessagesLimitSubscriber;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;

/**
 * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_messages_limit
 */
final class StopWorkerOnMessagesLimitSubscriberTest extends AbstractUnitTestCase
{
    public function testConstructorThrowsExceptionWhenMaxIsLessThanMin(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be less than or equal to argument');

        new StopWorkerOnMessagesLimitSubscriber(2, 1);
    }

    public function testEachWorkerStopsAfterMessagesLimit(): void
    {
        self::bootKernel(['environment' => 'two_messages_limit']);
        self::dispatchMessages(...\array_fill(0, 5, new SomeMessage()));
        $messageHandler = self::getService(SomeMessageHandler::class);

        self::consumeMessages();
        $firstWorkerHandledCount = $messageHandler->getHandledCount();
        self::consumeMessages();

        self::assertSame(2, $firstWorkerHandledCount);
        self::assertSame(4, $messageHandler->getHandledCount());
        self::assertSame(
            \array_fill(0, 2, 'Worker stopped due to maximum count of {count} messages processed'),
            self::getAsyncLogMessages()
        );
        self::assertLoggerHasInfo('Worker stopped due to maximum count of {count} messages processed', ['count' => 2]);
    }

    public function testIdleWorkerDoesNotReachMessagesLimit(): void
    {
        self::bootKernel(['environment' => 'two_messages_limit']);

        self::consumeMessages(timeLimit: 1);

        self::assertSame([], self::getAsyncLogMessages());
    }
}
