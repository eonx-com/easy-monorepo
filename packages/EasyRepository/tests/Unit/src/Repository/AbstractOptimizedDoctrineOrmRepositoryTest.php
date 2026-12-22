<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyRepository\Tests\Stub\Repository\OptimizedDoctrineOrmItemRepositoryStub;

final class AbstractOptimizedDoctrineOrmRepositoryTest extends AbstractDoctrineOrmRepositoryTestCase
{
    public function testPaginateUsesGivenPaginationOverDefaultOne(): void
    {
        [$item1, $item2, $item3] = $this->storeItems('title-1', 'title-2', 'title-3');
        $repository = self::getService(OptimizedDoctrineOrmItemRepositoryStub::class);

        $defaultPaginator = $repository->paginate();
        $customPaginator = $repository->paginate(new Pagination(3, 1));

        self::assertSame([$item1, $item2], $defaultPaginator->getItems());
        self::assertSame(3, $defaultPaginator->getTotalItems());
        self::assertSame([$item3], $customPaginator->getItems());
    }

    protected static function getRepositoryClass(): string
    {
        return OptimizedDoctrineOrmItemRepositoryStub::class;
    }
}
