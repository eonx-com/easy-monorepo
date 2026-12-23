<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Listener;

use EonX\EasyBatch\Common\Event\BatchCreatedEvent;
use EonX\EasyBatch\Common\Event\BatchCreatedFromArrayEvent;
use EonX\EasyBatch\Common\Event\BatchItemCreatedEvent;
use EonX\EasyBatch\Common\Event\BatchItemCreatedFromArrayEvent;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class ReplaceBatchObjectListener
{
    #[AsEventListener]
    public function replaceBatch(BatchCreatedFromArrayEvent $event): void
    {
        $event->setBatch(
            new Batch()
                ->setId('replaced-' . $event->getArray()['id'])
        );
    }

    #[AsEventListener]
    public function replaceBatchItem(BatchItemCreatedFromArrayEvent $event): void
    {
        $event->setBatchItem(
            new BatchItem()
                ->setId('replaced-' . $event->getArray()['id'])
        );
    }

    #[AsEventListener]
    public function replaceCreatedBatch(BatchCreatedEvent $event): void
    {
        $event->setBatch(
            new Batch()
                ->setName('replaced-batch')
        );
    }

    #[AsEventListener]
    public function replaceCreatedBatchItem(BatchItemCreatedEvent $event): void
    {
        $event->setBatchItem(
            new BatchItem()
                ->setName('replaced-batch-item')
        );
    }
}
