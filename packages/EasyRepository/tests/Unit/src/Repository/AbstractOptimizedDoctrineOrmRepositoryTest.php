<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use Doctrine\ORM\QueryBuilder;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyRepository\Tests\Stub\Entity\Product;
use EonX\EasyRepository\Tests\Stub\Repository\OptimizedDoctrineOrmItemRepositoryStub;

final class AbstractOptimizedDoctrineOrmRepositoryTest extends AbstractDoctrineOrmRepositoryTestCase
{
    public function testCreateLengthAwarePaginatorUsesGivenEntityAndAlias(): void
    {
        [, $product2] = $this->storeProducts('name-1', 'name-2');
        $repository = $this->getRepository();

        /** @var \EonX\EasyPagination\Paginator\DoctrineOrmLengthAwarePaginator $paginator */
        $paginator = $this->getMethodAsPublic($repository::class, 'createLengthAwarePaginator')
            ->invoke($repository, Product::class, 'product');
        $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder->andWhere("product.name = 'name-2'");
        });

        self::assertSame([$product2], $paginator->getItems());
    }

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

    public function testSetPaginationReplacesPreviousPagination(): void
    {
        [$item1, $item2, $item3] = $this->storeItems('title-1', 'title-2', 'title-3');
        $repository = self::getService(OptimizedDoctrineOrmItemRepositoryStub::class);

        $itemsBefore = $repository->paginate()
            ->getItems();
        $repository->setPagination(new Pagination(2, 2));
        $itemsAfter = $repository->paginate()
            ->getItems();

        self::assertSame([$item1, $item2], $itemsBefore);
        self::assertSame([$item3], $itemsAfter);
    }

    protected static function getRepositoryClass(): string
    {
        return OptimizedDoctrineOrmItemRepositoryStub::class;
    }
}
