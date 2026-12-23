<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Common\BatchObjectManager;

use EonX\EasyBatch\Common\Enum\BatchObjectStatus;
use EonX\EasyBatch\Common\Event\BatchCompletedEvent;
use EonX\EasyBatch\Common\Manager\BatchObjectManagerInterface;
use EonX\EasyBatch\Common\Repository\BatchItemRepositoryInterface;
use EonX\EasyBatch\Common\Repository\BatchRepositoryInterface;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\BatchEventRecorder;
use PHPUnit\Framework\Attributes\DataProvider;

final class RestoreStateBatchObjectManagerTest extends AbstractApplicationTestCase
{
    private BatchObjectManagerInterface $sut;

    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
        $this->sut = self::getService(BatchObjectManagerInterface::class);
    }

    /**
     * @see testRestoreBatchStateDispatchesEventWhenStoredStateIsWrong
     */
    public static function provideWrongStateData(): iterable
    {
        yield 'cancelled' => [
            'wrongState' => ['cancelled' => 5],
        ];

        yield 'failed' => [
            'wrongState' => ['failed' => 5],
        ];

        yield 'processed' => [
            'wrongState' => ['processed' => 5],
        ];

        yield 'succeeded' => [
            'wrongState' => ['succeeded' => 5],
        ];

        yield 'total' => [
            'wrongState' => ['total' => 5],
        ];

        yield 'status' => [
            'wrongState' => ['status' => 'succeeded'],
        ];
    }

    public function testRestoreBatchStateChangesStatusToProcessingWhenItemsAreLeft(): void
    {
        self::saveBatchWithItems([BatchObjectStatus::Succeeded, BatchObjectStatus::Created]);
        self::getConnection()->executeStatement(
            "UPDATE easy_batches SET status = 'succeeded_pending_approval', started_at = '2025-01-02 03:04:05'"
        );

        $this->sut->restoreBatchState('some-batch-id');

        self::assertBatchData(['processed' => 1, 'status' => 'processing', 'total' => 2], 'some-batch-id');
    }

    public function testRestoreBatchStateCompletesParentBatch(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([$nestedBatch]);
        self::getConnection()->update('easy_batch_items', ['status' => 'succeeded'], ['type' => 'message']);

        $this->sut->restoreBatchState($nestedBatch->getIdOrFail());

        self::assertSame('succeeded', self::getItemsData($batch)[0]['status']);
        self::assertBatchData(['processed' => 1, 'status' => 'succeeded'], (string) $batch->getId());
    }

    public function testRestoreBatchStateCountsItemsByStatus(): void
    {
        self::saveBatchWithItems([
            BatchObjectStatus::Cancelled,
            BatchObjectStatus::Failed,
            BatchObjectStatus::Failed,
            BatchObjectStatus::Succeeded,
            BatchObjectStatus::Succeeded,
            BatchObjectStatus::Succeeded,
            BatchObjectStatus::Pending,
        ]);

        $this->sut->restoreBatchState('some-batch-id');

        self::assertBatchData(
            ['cancelled' => 1, 'failed' => 2, 'processed' => 6, 'succeeded' => 3, 'total' => 7],
            'some-batch-id'
        );
    }

    /**
     * @param array<string, int|string> $wrongState
     */
    #[DataProvider('provideWrongStateData')]
    public function testRestoreBatchStateDispatchesEventWhenStoredStateIsWrong(array $wrongState): void
    {
        self::saveCompletedBatch();
        self::getConnection()->update('easy_batches', $wrongState, ['id' => 'some-batch-id']);

        $this->sut->restoreBatchState('some-batch-id');

        self::assertSame(
            [
                ['class' => BatchCompletedEvent::class, 'id' => 'some-batch-id'],
            ],
            self::getService(BatchEventRecorder::class)->getEvents()
        );
    }

    public function testRestoreBatchStateDoesNotDispatchEventWhenStoredStateIsCorrect(): void
    {
        self::saveCompletedBatch();

        $this->sut->restoreBatchState('some-batch-id');

        self::assertSame([], self::getService(BatchEventRecorder::class)->getEvents());
    }

    /**
     * @param \EonX\EasyBatch\Common\Enum\BatchObjectStatus[] $itemStatuses
     */
    private static function saveBatchWithItems(array $itemStatuses): void
    {
        self::getService(BatchRepositoryInterface::class)->save(new Batch()->setId('some-batch-id'));

        foreach ($itemStatuses as $itemStatus) {
            self::getService(BatchItemRepositoryInterface::class)->save(
                new BatchItem()
                    ->setBatchId('some-batch-id')
                    ->setMessage(new SomeMessage('some-message'))
                    ->setStatus($itemStatus)
            );
        }
    }

    private static function saveCompletedBatch(): void
    {
        self::saveBatchWithItems([
            BatchObjectStatus::Cancelled,
            BatchObjectStatus::Failed,
            BatchObjectStatus::Succeeded,
        ]);
        self::getConnection()->executeStatement(
            "UPDATE easy_batches SET cancelled = 1, failed = 1, processed = 3, succeeded = 1, total = 3,
            status = 'failed', started_at = '2025-01-02 03:04:05', finished_at = '2025-01-02 03:04:05'"
        );
    }
}
