<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Listener;

use EonX\EasyServerless\Event\ServerlessWorkerMessageFailedEvent;
use LogicException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;
use Throwable;

final class WorkerMessageListener
{
    private bool $isRejecting = false;

    private ?ServerlessWorkerMessageFailedEvent $lastFailedEvent = null;

    private ?Envelope $lastReceivedEnvelope = null;

    private ?Throwable $throwable = null;

    public function failWith(Throwable $throwable): void
    {
        $this->throwable = $throwable;
    }

    public function getLastFailedEvent(): ServerlessWorkerMessageFailedEvent
    {
        return $this->lastFailedEvent ?? throw new LogicException('No message failed.');
    }

    public function getLastReceivedEnvelope(): Envelope
    {
        return $this->lastReceivedEnvelope ?? throw new LogicException('No message was received.');
    }

    #[AsEventListener]
    public function onFailed(ServerlessWorkerMessageFailedEvent $event): void
    {
        $this->lastFailedEvent = $event;
    }

    /**
     * @throws \Throwable
     */
    #[AsEventListener]
    public function onReceived(WorkerMessageReceivedEvent $event): void
    {
        $this->lastReceivedEnvelope = $event->getEnvelope();

        if ($this->throwable !== null) {
            throw $this->throwable;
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
