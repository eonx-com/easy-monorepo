<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use Doctrine\ORM\QueryBuilder;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyRepository\Tests\Stub\Entity\Item;
use EonX\EasyRepository\Tests\Stub\Entity\Product;
use EonX\EasyRepository\Tests\Stub\Repository\PaginatedDoctrineOrmItemRepositoryStub;
use PHPUnit\Framework\Attributes\DataProvider;

final class AbstractPaginatedDoctrineOrmRepositoryTest extends AbstractDoctrineOrmTestCase
{
    /**
     * @see testAddPaginationToQueryLimitsResults
     */
    public static function providePaginationData(): iterable
    {
        yield 'default pagination' => [
            'pagination' => null,
            'expectedTitles' => ['title-1', 'title-2'],
        ];

        yield 'given pagination' => [
            'pagination' => new Pagination(3, 1),
            'expectedTitles' => ['title-3'],
        ];
    }

    /**
     * @param string[] $expectedTitles
     */
    #[DataProvider('providePaginationData')]
    public function testAddPaginationToQueryLimitsResults(?Pagination $pagination, array $expectedTitles): void
    {
        $this->storeItems('title-1', 'title-2', 'title-3');
        $repository = $this->getRepository();
        $query = self::getEntityManager()
            ->createQuery('SELECT i.title FROM ' . Item::class . ' i ORDER BY i.id');

        $this->getMethodAsPublic($repository::class, 'addPaginationToQuery')
            ->invoke($repository, $query, $pagination);

        self::assertSame($expectedTitles, $query->getSingleColumnResult());
    }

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
        $repository = self::getService(PaginatedDoctrineOrmItemRepositoryStub::class);

        $defaultPaginator = $repository->paginate();
        $customPaginator = $repository->paginate(new Pagination(3, 1));

        self::assertSame([$item1, $item2], $defaultPaginator->getItems());
        self::assertSame(3, $defaultPaginator->getTotalItems());
        self::assertSame([$item3], $customPaginator->getItems());
    }

    protected static function getRepositoryClass(): string
    {
        return PaginatedDoctrineOrmItemRepositoryStub::class;
    }
}
