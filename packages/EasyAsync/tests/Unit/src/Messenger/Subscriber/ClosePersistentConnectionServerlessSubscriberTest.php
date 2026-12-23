<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Subscriber;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyAsync\Doctrine\Closer\ConnectionCloser;
use EonX\EasyAsync\Messenger\Subscriber\ClosePersistentConnectionServerlessSubscriber;
use EonX\EasyAsync\Tests\Fixture\App\Listener\WorkerMessageReceivedListener;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyServerless\Messenger\Event\EnvelopeDispatchedEvent;
use stdClass;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;

final class ClosePersistentConnectionServerlessSubscriberTest extends AbstractUnitTestCase
{
    public function testClosesConnectionAgainAfterNewDispatchedEnvelope(): void
    {
        $sut = new ClosePersistentConnectionServerlessSubscriber(self::getService(ConnectionCloser::class), 0.0);
        $sut->onEnvelopeDispatched(new EnvelopeDispatchedEvent());
        $sut->onWorkerMessageReceived(new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async'));
        $connection = self::getOpenConnection();
        $sut->onEnvelopeDispatched(new EnvelopeDispatchedEvent());

        $sut->onWorkerMessageReceived(new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async'));

        self::assertFalse($connection->isConnected());
    }

    public function testClosesConnectionBeforeOtherListenersRun(): void
    {
        self::bootKernel(['environment' => 'serverless']);
        self::getOpenConnection();
        self::getService(EventDispatcherInterface::class)->dispatch(new EnvelopeDispatchedEvent());

        self::getService(EventDispatcherInterface::class)->dispatch(
            new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async')
        );

        self::assertFalse(self::getService(WorkerMessageReceivedListener::class)->isConnectionOpen());
    }

    public function testClosesConnectionOnNextMessageAfterIdlePeriod(): void
    {
        self::bootKernel(['environment' => 'serverless']);
        $connection = self::getService(EntityManagerInterface::class)->getConnection();
        $connection->getDatabase();

        self::getService(EventDispatcherInterface::class)->dispatch(new EnvelopeDispatchedEvent());
        self::assertTrue($connection->isConnected());

        self::getService(EventDispatcherInterface::class)->dispatch(
            new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async')
        );
        self::assertFalse($connection->isConnected());
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testClosesConnectionsOfOnlyGivenManagers(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $defaultConnection = self::getOpenConnection('default');
        $otherConnection = self::getOpenConnection('other');
        $sut = new ClosePersistentConnectionServerlessSubscriber(
            self::getService(ConnectionCloser::class),
            0.0,
            ['other']
        );
        $sut->onEnvelopeDispatched(new EnvelopeDispatchedEvent());

        $sut->onWorkerMessageReceived(new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async'));

        self::assertTrue($defaultConnection->isConnected());
        self::assertFalse($otherConnection->isConnected());
    }

    public function testCountsIdleTimeFromLastDispatchedEnvelope(): void
    {
        $connection = self::getOpenConnection();
        $sut = new ClosePersistentConnectionServerlessSubscriber(self::getService(ConnectionCloser::class), 0.5);
        $sut->onEnvelopeDispatched(new EnvelopeDispatchedEvent());
        \usleep(600_000);
        $sut->onEnvelopeDispatched(new EnvelopeDispatchedEvent());

        $sut->onWorkerMessageReceived(new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async'));

        self::assertTrue($connection->isConnected());
    }

    public function testDoesNotCloseConnectionAgainWithoutNewDispatchedEnvelope(): void
    {
        $sut = new ClosePersistentConnectionServerlessSubscriber(self::getService(ConnectionCloser::class), 0.0);
        $sut->onEnvelopeDispatched(new EnvelopeDispatchedEvent());
        $sut->onWorkerMessageReceived(new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async'));
        $connection = self::getOpenConnection();

        $sut->onWorkerMessageReceived(new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async'));

        self::assertTrue($connection->isConnected());
    }

    public function testDoesNotCloseConnectionBeforeDefaultMaxIdleTime(): void
    {
        self::bootKernel(['environment' => 'serverless_default_idle_time']);
        $connection = self::getService(EntityManagerInterface::class)->getConnection();
        $connection->getDatabase();
        self::getService(EventDispatcherInterface::class)->dispatch(new EnvelopeDispatchedEvent());

        self::getService(EventDispatcherInterface::class)->dispatch(
            new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async')
        );

        self::assertTrue($connection->isConnected());
    }

    public function testDoesNotCloseConnectionWithoutPreviousEnvelopeDispatchedEvent(): void
    {
        self::bootKernel(['environment' => 'serverless']);
        $connection = self::getService(EntityManagerInterface::class)->getConnection();
        $connection->getDatabase();

        self::getService(EventDispatcherInterface::class)->dispatch(
            new WorkerMessageReceivedEvent(new Envelope(new stdClass()), 'async')
        );

        self::assertTrue($connection->isConnected());
    }

    public function testServiceIsRegisteredAsEventSubscriber(): void
    {
        self::bootKernel(['environment' => 'serverless']);

        self::assertTrue(self::getContainer()->has(ClosePersistentConnectionServerlessSubscriber::class));
    }
}
