<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Recorder;

use EonX\EasyBatch\Common\Event\AbstractBatchEvent;
use EonX\EasyBatch\Common\Event\AbstractBatchItemEvent;
use EonX\EasyBatch\Common\Event\BatchCancelledEvent;
use EonX\EasyBatch\Common\Event\BatchCompletedEvent;
use EonX\EasyBatch\Common\Event\BatchItemCancelledEvent;
use EonX\EasyBatch\Common\Event\BatchItemCompletedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class BatchEventRecorder
{
    /**
     * @var array<array{class: class-string, id: int|string|null}>
     */
    private array $events = [];

    /**
     * @return array<array{class: class-string, id: int|string|null}>
     */
    public function getEvents(): array
    {
        return $this->events;
    }

    #[AsEventListener(BatchCancelledEvent::class)]
    #[AsEventListener(BatchCompletedEvent::class)]
    public function recordBatchEvent(AbstractBatchEvent $event): void
    {
        $this->events[] = [
            'class' => $event::class,
            'id' => $event->getBatch()
                ->getId(),
        ];
    }

    #[AsEventListener(BatchItemCancelledEvent::class)]
    #[AsEventListener(BatchItemCompletedEvent::class)]
    public function recordBatchItemEvent(AbstractBatchItemEvent $event): void
    {
        $this->events[] = [
            'class' => $event::class,
            'id' => $event->getBatchItem()
                ->getId(),
        ];
    }
}
