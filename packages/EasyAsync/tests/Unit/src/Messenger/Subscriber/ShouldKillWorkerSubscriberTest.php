<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Subscriber;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyAsync\Doctrine\Exception\DoctrineManagerClosedException;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeFailingMessage;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;

final class ShouldKillWorkerSubscriberTest extends AbstractUnitTestCase
{
    public function testWorkerContinuesAfterOtherException(): void
    {
        self::bootKernel();
        self::dispatchMessages(new SomeFailingMessage(), new SomeMessage());

        self::consumeMessages(limit: 2);

        self::assertSame(1, self::getService(SomeMessageHandler::class)->getHandledCount());
        self::assertSame([], self::getAsyncLogMessages());
    }

    public function testWorkerStopsAfterShouldKillWorkerException(): void
    {
        self::bootKernel();
        self::dispatchMessages(new SomeMessage(), new SomeMessage());
        self::getService(EntityManagerInterface::class)->close();

        self::consumeMessages();

        $expectedMessage = \sprintf('Kill worker because of exception "%s"', DoctrineManagerClosedException::class);
        self::assertSame([$expectedMessage], self::getAsyncLogMessages());
        self::assertLoggerHasWarning($expectedMessage);
    }
}
