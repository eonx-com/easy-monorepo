<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Doctrine\Iterator;

use EonX\EasyBatch\Common\Iterator\BatchItemIteratorInterface;
use EonX\EasyBatch\Common\Repository\BatchItemRepositoryInterface;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Common\ValueObject\BatchItemIteratorConfig;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Paginator\LengthAwarePaginatorInterface;

final class BatchItemIteratorTest extends AbstractApplicationTestCase
{
    public function testIterateThroughItemsCallsPageCallbackOnceForSinglePage(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        $pageSizes = [];
        $config = new BatchItemIteratorConfig($batch->getIdOrFail(), static fn(): null => null)
            ->setCurrentPageCallback(static function (array $items) use (&$pageSizes): void {
                $pageSizes[] = \count($items);
            });

        self::getService(BatchItemIteratorInterface::class)->iterateThroughItems($config);

        self::assertSame([1], $pageSizes);
    }

    public function testIterateThroughItemsUsesPaginatorReturnedByExtendCallback(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        $anotherBatch = self::dispatchBatch([new SomeMessage('another-message')]);
        $anotherBatchPaginator = self::getService(BatchItemRepositoryInterface::class)
            ->paginateItems(new Pagination(1, 15), $anotherBatch->getIdOrFail());
        $batchIds = [];
        $config = new BatchItemIteratorConfig(
            $batch->getIdOrFail(),
            static function (BatchItem $batchItem) use (&$batchIds): void {
                $batchIds[] = $batchItem->getBatchId();
            }
        )
            ->setExtendPaginator(static fn(): LengthAwarePaginatorInterface => $anotherBatchPaginator);

        self::getService(BatchItemIteratorInterface::class)->iterateThroughItems($config);

        self::assertSame([$anotherBatch->getId()], $batchIds);
    }
}
