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

final class BatchItemRepositoryTest extends AbstractApplicationTestCase
{
    private BatchItemRepositoryInterface $sut;

    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
        $this->sut = self::getService(BatchItemRepositoryInterface::class);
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
