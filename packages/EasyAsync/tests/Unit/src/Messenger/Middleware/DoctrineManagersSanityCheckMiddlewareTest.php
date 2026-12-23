<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Middleware;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Checker\ManagersSanityChecker;
use EonX\EasyAsync\Doctrine\Exception\DoctrineManagerClosedException;
use EonX\EasyAsync\Messenger\Middleware\DoctrineManagersSanityCheckMiddleware;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;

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

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testOnlyGivenManagersAreChecked(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        foreach (['default', 'other'] as $managerName) {
            /** @var \Doctrine\ORM\EntityManagerInterface $manager */
            $manager = self::getService(ManagerRegistry::class)->getManager($managerName);
            $manager->close();
        }
        $sut = new DoctrineManagersSanityCheckMiddleware(self::getService(ManagersSanityChecker::class), ['other']);
        $this->expectException(DoctrineManagerClosedException::class);
        $this->expectExceptionMessage('Manager "other" closed');

        $sut->handle(new Envelope(new SomeMessage(), [new ConsumedByWorkerStamp()]), new StackMiddleware());
    }
}
