<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Doctrine\Repository;

use EonX\EasyBatch\Common\Enum\BatchObjectStatus;
use EonX\EasyBatch\Common\Exception\BatchItemNotFoundException;
use EonX\EasyBatch\Common\Repository\BatchItemRepositoryInterface;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyPagination\Pagination\Pagination;

final class BatchItemRepositoryTest extends AbstractApplicationTestCase
{
    private BatchItemRepositoryInterface $sut;

    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
        $this->sut = self::getService(BatchItemRepositoryInterface::class);
    }

    public function testFindCountsForBatchCountsOnlyItemsOfBatch(): void
    {
        $this->saveItem('some-item-id', BatchObjectStatus::Succeeded);
        $this->sut->save(
            new BatchItem()
                ->setBatchId('another-batch-id')
                ->setId('another-item-id')
                ->setMessage(new SomeMessage('some-message'))
                ->setStatus(BatchObjectStatus::Succeeded)
        );

        $result = $this->sut->findCountsForBatch('some-batch-id');

        self::assertSame(1, $result->countSucceeded());
        self::assertSame(1, $result->countTotal());
    }

    public function testFindForProcessChangesCreatedStatusToPending(): void
    {
        $this->saveItem('some-item-id');
        $this->saveItem('another-item-id');

        $result = $this->sut->findForProcess('some-item-id');

        self::assertSame(BatchObjectStatus::Pending, $result->getStatus());
        self::assertSame(['pending', 'created'], $this->getStatuses());
    }

    public function testFindOrFailThrowsExceptionWhenItemDoesNotExist(): void
    {
        $this->expectException(BatchItemNotFoundException::class);
        $this->expectExceptionMessage('BatchItem for id "some-item-id" not found');

        $this->sut->findOrFail('some-item-id');
    }

    public function testPaginateItemsSortsItemsByCreationDate(): void
    {
        $this->saveItem('new-item-id', BatchObjectStatus::Created);
        $this->saveItem('old-item-id', BatchObjectStatus::Pending);
        self::getConnection()->update(
            'easy_batch_items',
            ['created_at' => '2025-01-02 03:04:05'],
            ['id' => 'old-item-id']
        );

        $items = $this->sut->paginateItems(new Pagination(1, 15), 'some-batch-id')
            ->getItems();

        self::assertSame(
            ['old-item-id', 'new-item-id'],
            \array_map(static fn(BatchItem $item): int|string|null => $item->getId(), $items)
        );
    }

    public function testUpdateStatusToPendingChangesOnlyCreatedItems(): void
    {
        $items = [
            $this->saveItem('some-item-id'),
            $this->saveItem('succeeded-item-id', BatchObjectStatus::Succeeded),
        ];
        $this->saveItem('another-item-id');

        $this->sut->updateStatusToPending($items);

        self::assertSame(['pending', 'succeeded', 'created'], $this->getStatuses());
    }

    public function testUpdateStatusToPendingDoesNothingWithoutItems(): void
    {
        $this->saveItem('some-item-id');

        $this->sut->updateStatusToPending([]);

        self::assertSame(['created'], $this->getStatuses());
    }

    /**
     * @return array<int|string|null>
     */
    private function getStatuses(): array
    {
        return \array_column(self::getItemsData(new Batch()->setId('some-batch-id')), 'status');
    }

    private function saveItem(string $id, BatchObjectStatus $status = BatchObjectStatus::Created): BatchItem
    {
        return $this->sut->save(
            new BatchItem()
                ->setBatchId('some-batch-id')
                ->setId($id)
                ->setMessage(new SomeMessage('some-message'))
                ->setStatus($status)
        );
    }
}
