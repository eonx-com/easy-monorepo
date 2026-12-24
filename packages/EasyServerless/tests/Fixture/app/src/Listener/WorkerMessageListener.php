<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Listener;

use EonX\EasyServerless\Event\ServerlessWorkerMessageFailedEvent;
use EonX\EasyServerless\Messenger\Event\EnvelopeDispatchedEvent;
use EonX\EasyServerless\Tests\Fixture\App\Resetter\SomeResetter;
use LogicException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageHandledEvent;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Symfony\Component\Messenger\Stamp\StampInterface;
use Throwable;

final class WorkerMessageListener
{
    private bool $isRejecting = false;

    private ?ServerlessWorkerMessageFailedEvent $lastFailedEvent = null;

    private ?WorkerMessageHandledEvent $lastHandledEvent = null;

    private ?WorkerMessageReceivedEvent $lastReceivedEvent = null;

    /**
     * @var int[]
     */
    private array $resetCountsOnDispatched = [];

    private ?StampInterface $stamp = null;

    private ?Throwable $throwable = null;

    public function __construct(
        private readonly SomeResetter $resetter,
    ) {}

    public function addStamp(StampInterface $stamp): void
    {
        $this->stamp = $stamp;
    }

    public function failWith(Throwable $throwable): void
    {
        $this->throwable = $throwable;
    }

    public function getLastFailedEvent(): ServerlessWorkerMessageFailedEvent
    {
        return $this->lastFailedEvent ?? throw new LogicException('No message failed.');
    }

    public function getLastHandledEvent(): WorkerMessageHandledEvent
    {
        return $this->lastHandledEvent ?? throw new LogicException('No message was handled.');
    }

    public function getLastReceivedEvent(): WorkerMessageReceivedEvent
    {
        return $this->lastReceivedEvent ?? throw new LogicException('No message was received.');
    }

    /**
     * @return int[]
     */
    public function getResetCountsOnDispatched(): array
    {
        return $this->resetCountsOnDispatched;
    }

    #[AsEventListener(priority: -1_000)]
    public function onDispatched(EnvelopeDispatchedEvent $event): void
    {
        $this->resetCountsOnDispatched[] = $this->resetter->getResetCount();
    }

    #[AsEventListener]
    public function onFailed(ServerlessWorkerMessageFailedEvent $event): void
    {
        $this->lastFailedEvent = $event;
    }

    #[AsEventListener]
    public function onHandled(WorkerMessageHandledEvent $event): void
    {
        $this->lastHandledEvent = $event;
    }

    /**
     * @throws \Throwable
     */
    #[AsEventListener]
    public function onReceived(WorkerMessageReceivedEvent $event): void
    {
        $this->lastReceivedEvent = $event;

        if ($this->throwable !== null) {
            throw $this->throwable;
        }

        if ($this->stamp !== null) {
            $event->addStamps($this->stamp);
        }

        if ($this->isRejecting) {
            $event->shouldHandle(false);
        }
    }

    public function reject(): void
    {
        $this->isRejecting = true;
    }
}
