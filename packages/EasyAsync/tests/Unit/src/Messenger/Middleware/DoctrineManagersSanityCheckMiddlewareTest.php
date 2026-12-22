<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Middleware;

use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;

final class DoctrineManagersSanityCheckMiddlewareTest extends AbstractUnitTestCase
{
    public function testMessageIsNotHandledByWorkerWhenManagerIsClosed(): void
    {
        self::bootKernel();
        self::dispatchMessages(new SomeMessage());
        self::getEntityManager()->close();

        self::consumeMessages(limit: 1);

        self::assertSame(0, self::getService(SomeMessageHandler::class)->getHandledCount());
    }

    public function testMessageIsSentToTransportWhenManagerIsClosed(): void
    {
        self::bootKernel();
        self::getEntityManager()->close();

        self::dispatchMessages(new SomeMessage());

        /** @var \Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport $transport */
        $transport = self::getService('messenger.transport.async');
        self::assertCount(1, $transport->getSent());
    }
}
