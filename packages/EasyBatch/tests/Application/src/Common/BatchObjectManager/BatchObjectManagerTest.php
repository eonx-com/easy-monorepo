<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Common\BatchObjectManager;

use EonX\EasyBatch\Common\Enum\BatchObjectStatus;
use EonX\EasyBatch\Common\Event\BatchCancelledEvent;
use EonX\EasyBatch\Common\Event\BatchCompletedEvent;
use EonX\EasyBatch\Common\Event\BatchItemCancelledEvent;
use EonX\EasyBatch\Common\Event\BatchItemCompletedEvent;
use EonX\EasyBatch\Common\Exception\BatchObjectInvalidException;
use EonX\EasyBatch\Common\Exception\BatchObjectNotSupportedException;
use EonX\EasyBatch\Common\Factory\BatchFactoryInterface;
use EonX\EasyBatch\Common\Manager\BatchObjectManagerInterface;
use EonX\EasyBatch\Common\Repository\BatchItemRepositoryInterface;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Common\ValueObject\MessageWrapper;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\BatchEventRecorder;
use EonX\EasyBatch\Tests\Fixture\App\ValueObject\UnsupportedBatchObject;

final class BatchObjectManagerTest extends AbstractApplicationTestCase
{
    private BatchObjectManagerInterface $sut;

    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
        $this->sut = self::getService(BatchObjectManagerInterface::class);
    }

    public function testApproveBatchCompletesIt(): void
    {
        $batch = $this->sut->dispatchBatch(
            new Batch()
                ->setItems([new SomeMessage('some-message')])
                ->setApprovalRequired()
        );
        self::consumeAsyncMessages();
        $storedBatch = self::findBatch($batch);
        self::assertSame(BatchObjectStatus::SucceededPendingApproval, $storedBatch->getStatus());
        $finishedAt = $storedBatch->getFinishedAt()?->format('Y-m-d H:i:s.u');
        self::assertNotNull($finishedAt);

        $this->sut->approve($storedBatch);

        self::assertBatchData(['finished_at' => $finishedAt, 'status' => 'succeeded'], (string) $batch->getId());
        self::assertSame(
            [
                ['class' => BatchItemCompletedEvent::class, 'id' => self::getItemsData($batch)[0]['id']],
                ['class' => BatchCompletedEvent::class, 'id' => $batch->getId()],
            ],
            self::getService(BatchEventRecorder::class)->getEvents()
        );
    }

    public function testApproveDoesNothingWhenBatchIsSucceeded(): void
    {
        $batch = new Batch()
            ->setStatus(BatchObjectStatus::Succeeded);

        $result = $this->sut->approve($batch);

        self::assertSame($batch, $result);
        self::assertNull($batch->getId());
        self::assertSame([], self::getService(BatchEventRecorder::class)->getEvents());
    }

    public function testApproveItemDispatchesItsDependentItems(): void
    {
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('some-message'))
                ->setApprovalRequired(true)
                ->setName('some-name'),
            new MessageWrapper(new SomeMessage('dependent-message'))
                ->setDependsOn('some-name'),
        ]);
        self::consumeAsyncMessages();
        self::assertHandledMessages(['some-message']);

        $this->sut->approve(self::findItem($batch));
        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message', 'dependent-message']);
        self::assertBatchData(
            ['processed' => 2, 'status' => 'succeeded', 'succeeded' => 2],
            (string) $batch->getId()
        );
    }

    public function testApproveItemOfNestedBatchCompletesNestedBatch(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([
            new MessageWrapper($nestedBatch)
                ->setApprovalRequired(true),
        ]);
        self::consumeAsyncMessages();
        self::assertBatchData(['status' => 'succeeded_pending_approval'], (string) $nestedBatch->getId());

        $this->sut->approve(self::findItem($batch));

        self::assertBatchData(['status' => 'succeeded'], (string) $nestedBatch->getId());
        self::assertBatchData(['status' => 'succeeded', 'succeeded' => 1], (string) $batch->getId());
        self::assertSame(1, self::getItemsData($batch)[0]['attempts']);
    }

    public function testApproveNestedBatchCompletesParentBatch(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([
            new MessageWrapper($nestedBatch)
                ->setApprovalRequired(true),
        ]);
        self::consumeAsyncMessages();

        $this->sut->approve(self::findBatch($nestedBatch));

        self::assertSame('succeeded', self::getItemsData($batch)[0]['status']);
        self::assertBatchData(['status' => 'succeeded', 'succeeded' => 1], (string) $batch->getId());
    }

    public function testApproveThrowsExceptionWhenBatchObjectIsNotPendingApproval(): void
    {
        $this->expectException(BatchObjectNotSupportedException::class);
        $this->expectExceptionMessage(\sprintf(
            'Cannot approve BatchObject of type "%s" with status "processing"',
            Batch::class
        ));

        $this->sut->approve(
            new Batch()
                ->setStatus(BatchObjectStatus::Processing)
        );
    }

    public function testApproveThrowsExceptionWhenBatchObjectIsNotSupported(): void
    {
        $this->expectException(BatchObjectNotSupportedException::class);
        $this->expectExceptionMessage(\sprintf(
            'BatchObject of type "%s" not supported. Supported types: ["%s", "%s"]',
            UnsupportedBatchObject::class,
            Batch::class,
            BatchItem::class
        ));

        $this->sut->approve(
            new UnsupportedBatchObject()
                ->setStatus(BatchObjectStatus::SucceededPendingApproval)
        );
    }

    public function testCancelBatchCancelsItsItems(): void
    {
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);

        $this->sut->cancel(self::findBatch($batch));
        self::consumeAsyncMessages();

        self::assertHandledMessages([]);
        $item = self::getItemsData($batch)[0];
        self::assertSame('cancelled', $item['status']);
        self::assertNotNull($item['cancelled_at']);
        self::assertSame(1, $item['attempts']);
        self::assertBatchData(
            ['cancelled' => 1, 'processed' => 1, 'status' => 'cancelled'],
            (string) $batch->getId()
        );
        self::assertSame(
            [
                ['class' => BatchItemCancelledEvent::class, 'id' => $item['id']],
                ['class' => BatchCancelledEvent::class, 'id' => $batch->getId()],
            ],
            self::getService(BatchEventRecorder::class)->getEvents()
        );
    }

    public function testCancelBatchCancelsNestedBatchAndDependentItems(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([
            new MessageWrapper($nestedBatch)
                ->setName('some-name'),
            new MessageWrapper(new SomeMessage('dependent-message'))
                ->setDependsOn('some-name'),
        ]);

        $this->sut->cancel(self::findBatch($batch));

        self::assertSame(['cancelled', 'cancelled'], \array_column(self::getItemsData($batch), 'status'));
        self::assertSame(['cancelled'], \array_column(self::getItemsData($nestedBatch), 'status'));
        self::assertBatchData(['cancelled' => 1, 'status' => 'cancelled'], (string) $nestedBatch->getId());
        self::assertBatchData(['cancelled' => 2, 'status' => 'cancelled'], (string) $batch->getId());
    }

    public function testCancelBatchKeepsCompletedItems(): void
    {
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('message-to-approve'))
                ->setApprovalRequired(true),
            new SomeMessage('some-message'),
        ]);
        self::consumeAsyncMessages();

        $this->sut->cancel(self::findBatch($batch));

        self::assertSame(['cancelled', 'succeeded'], \array_column(self::getItemsData($batch), 'status'));
        self::assertBatchData(
            ['cancelled' => 1, 'processed' => 2, 'status' => 'cancelled', 'succeeded' => 1],
            (string) $batch->getId()
        );
    }

    public function testCancelDoesNothingWhenBatchIsCancelled(): void
    {
        $batch = new Batch()
            ->setStatus(BatchObjectStatus::Cancelled);

        $result = $this->sut->cancel($batch);

        self::assertSame($batch, $result);
        self::assertNull($batch->getCancelledAt());
        self::assertSame([], self::getService(BatchEventRecorder::class)->getEvents());
    }

    public function testCancelItemOfNestedBatchCancelsNestedBatchAndParentItem(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([$nestedBatch]);

        $this->sut->cancel(self::findItem($nestedBatch));

        self::assertBatchData(['cancelled' => 1, 'status' => 'cancelled'], (string) $nestedBatch->getId());
        self::assertNotNull(self::findBatch($nestedBatch)->getCancelledAt());
        self::assertSame('cancelled', self::getItemsData($batch)[0]['status']);
        self::assertBatchData(['cancelled' => 1, 'status' => 'cancelled'], (string) $batch->getId());
    }

    public function testCancelNestedBatchCancelsItsParentItem(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([$nestedBatch, new SomeMessage('some-message')]);

        $this->sut->cancel(self::findBatch($nestedBatch));
        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message']);
        self::assertSame(['cancelled', 'succeeded'], \array_column(self::getItemsData($batch), 'status'));
        self::assertBatchData(
            ['cancelled' => 1, 'processed' => 2, 'status' => 'failed', 'succeeded' => 1],
            (string) $batch->getId()
        );
    }

    public function testCancelThrowsExceptionWhenBatchObjectIsCompleted(): void
    {
        $this->expectException(BatchObjectInvalidException::class);
        $this->expectExceptionMessage('Cannot cancel already completed batch object "some-batch-id"');

        $this->sut->cancel(
            new Batch()
                ->setId('some-batch-id')
                ->setStatus(BatchObjectStatus::Succeeded)
        );
    }

    public function testCancelThrowsExceptionWhenBatchObjectIsNotSupported(): void
    {
        $this->expectException(BatchObjectNotSupportedException::class);
        $this->expectExceptionMessage(\sprintf(
            'BatchObject of type "%s" not supported. Supported types: ["%s", "%s"]',
            UnsupportedBatchObject::class,
            Batch::class,
            BatchItem::class
        ));

        $this->sut->cancel(new UnsupportedBatchObject());
    }

    public function testDispatchBatchCallsCallbackOnlyBeforeFirstDispatch(): void
    {
        $calls = [];
        $beforeFirstDispatch = static function (Batch $batch) use (&$calls): void {
            $calls[] = [
                'batchId' => $batch->getId(),
                'sentMessages' => \count(self::getMessagesSentToTransport('async')),
            ];
        };
        $batch = new Batch()
            ->setItems([new SomeMessage('some-message')]);

        $this->sut->dispatchBatch($batch, $beforeFirstDispatch);
        $this->sut->dispatchBatch($batch, $beforeFirstDispatch);

        self::assertNotNull($batch->getId());
        self::assertSame([['batchId' => $batch->getId(), 'sentMessages' => 0]], $calls);
        self::assertCountOfMessagesSentToAsyncTransport(1);
    }

    private static function findBatch(Batch $batch): Batch
    {
        $data = self::getConnection()->fetchAssociative('SELECT * FROM easy_batches WHERE id = ?', [$batch->getId()]);
        self::assertIsArray($data);
        /** @var \EonX\EasyBatch\Common\ValueObject\Batch $storedBatch */
        $storedBatch = self::getService(BatchFactoryInterface::class)->createFromArray($data);

        return $storedBatch;
    }

    private static function findItem(Batch $batch): BatchItem
    {
        return self::getService(BatchItemRepositoryInterface::class)
            ->findOrFail((string) self::getItemsData($batch)[0]['id']);
    }
}
