<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Paginator;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\QueryException;
use Doctrine\ORM\QueryBuilder;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Pagination\PaginationInterface;
use EonX\EasyPagination\Paginator\DoctrineOrmLengthAwarePaginator;
use EonX\EasyPagination\Tests\Stub\Driver\RowsEstimateDriverStub;
use EonX\EasyPagination\Tests\Stub\Entity\ChildItem;
use EonX\EasyPagination\Tests\Stub\Entity\Item;
use EonX\EasyPagination\Tests\Stub\Enum\Status;
use EonX\EasyPagination\Tests\Stub\Walker\StatementListSqlWalkerStub;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

final class DoctrineOrmLengthAwarePaginatorTest extends AbstractDoctrineOrmPaginatorTestCase
{
    /**
     * @see testPaginator
     */
    public static function providePaginatorData(): iterable
    {
        yield 'Default 0 items' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager): void {
                self::createItemsTable($manager);
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
                self::assertEquals(0, $paginator->getTotalItems());
            },
        ];

        yield 'High pagination when no items in db' => [
            Pagination::create(10, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager): void {
                self::createItemsTable($manager);
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
                self::assertEquals(0, $paginator->getTotalItems());
            },
        ];

        yield 'Default 1 item' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
            },
        ];

        yield '2 items filter 1' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager, DoctrineOrmLengthAwarePaginator $paginator): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');
                self::addItemToTable($manager, 'my-title-1');

                $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder
                        ->where('i.title = :title')
                        ->setParameter('title', 'my-title-1');
                });
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
            },
        ];

        yield '2 items filter 1 with enum parameter' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager, DoctrineOrmLengthAwarePaginator $paginator): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title', Status::Active);
                self::addItemToTable($manager, 'my-title-1', Status::Inactive);

                $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder
                        ->where('i.status = :status')
                        ->setParameter('status', Status::Inactive);
                });
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
            },
        ];

        yield '1 item select everything by default' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertInstanceOf(Item::class, $item);
                self::assertEquals(1, $item->getId());
                self::assertEquals('my-title', $item->getTitle());
            },
        ];

        yield '1 item select everything explicitly' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager, DoctrineOrmLengthAwarePaginator $paginator): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');

                $paginator->setSelect('*');
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertInstanceOf(Item::class, $item);
                self::assertEquals(1, $item->getId());
                self::assertEquals('my-title', $item->getTitle());
            },
        ];

        yield '1 item select only title' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager, DoctrineOrmLengthAwarePaginator $paginator): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');

                $paginator->setSelect('i.title');
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertIsArray($item);
                self::assertArrayNotHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item transform entity to array' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager, DoctrineOrmLengthAwarePaginator $paginator): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');

                $paginator->setTransformer(static fn(Item $item): array => [
                    'id' => $item->getId(),
                    'title' => $item->getTitle(),
                ]);
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertIsArray($item);
                self::assertEquals(1, $item['id']);
                self::assertEquals('my-title', $item['title']);
            },
        ];

        yield 'Paginate children of item by title' => [
            Pagination::create(1, 15),
            ChildItem::class,
            'ci',
            null,
            function (EntityManagerInterface $manager, DoctrineOrmLengthAwarePaginator $paginator): void {
                self::createItemsTable($manager);
                self::createParentsTable($manager);
                $item = self::addItemToTable($manager, 'my-parent');
                self::addChildItemToTable($manager, 'my-child', $item);

                $paginator->hasJoinsInQuery();
                $paginator->setCommonCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder
                        ->join('ci.item', 'i', 'WITH', 'i.title = :title')
                        ->setParameter('title', 'my-parent');
                });
                $paginator->setGetItemsCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder->addSelect('i');
                });
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                $childItem = $paginator->getItems()[0] ?? null;

                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertInstanceOf(ChildItem::class, $childItem);
                self::assertInstanceOf(Item::class, $childItem->getItem());
                self::assertInstanceOf(Uuid::class, $childItem->getId());
                self::assertEquals(1, $childItem->getItem()->getId());
                self::assertEquals('my-parent', $childItem->getItem()->getTitle());
                self::assertEquals('my-child', $childItem->getTitle());
            },
        ];

        yield '2 items indexed by title' => [
            Pagination::create(1, 15),
            Item::class,
            'i',
            'i.title',
            function (EntityManagerInterface $manager): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');
                self::addItemToTable($manager, 'my-title-1');
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertSame(['my-title', 'my-title-1'], \array_keys($paginator->getItems()));
                self::assertSame(2, $paginator->getTotalItems());
            },
        ];

        yield '2 items, 1 perPage' => [
            Pagination::create(1, 1),
            Item::class,
            'i',
            null,
            function (EntityManagerInterface $manager): void {
                self::createItemsTable($manager);
                self::addItemToTable($manager, 'my-title');
                self::addItemToTable($manager, 'my-title-1');
            },
            static function (DoctrineOrmLengthAwarePaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
                self::assertEquals(2, $paginator->getTotalItems());
            },
        ];
    }

    /**
     * @see testGetTotalItemsInLargeDataset
     */
    public static function providePreciseResultsLimits(): iterable
    {
        yield 'Estimate above the limit' => [
            'preciseResultsLimit' => 1999,
            'expectedTotalItems' => 2000,
        ];

        yield 'Estimate equal to the limit' => [
            'preciseResultsLimit' => 2000,
            'expectedTotalItems' => 2,
        ];
    }

    #[DataProvider('providePreciseResultsLimits')]
    public function testGetTotalItemsInLargeDataset(int $preciseResultsLimit, int $expectedTotalItems): void
    {
        $sut = $this->createLargeDatasetPaginator();
        $sut->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder
                ->where('i.status = :status')
                ->andWhere('i.title >= :from AND i.title < :to AND LENGTH(i.title) = LENGTH(:from)')
                ->setParameter('from', 'title-1')
                ->setParameter('status', Status::Active)
                ->setParameter('to', 'title-3');
        });
        $sut->setLargeDatasetPaginationPreciseResultsLimit($preciseResultsLimit);

        self::assertSame($expectedTotalItems, $sut->getTotalItems());
    }

    public function testGetTotalItemsInLargeDatasetIsPreciseWhenQueryHasStatementList(): void
    {
        $sut = $this->createLargeDatasetPaginator();
        $this->getEntityManager()
            ->getConfiguration()
            ->setDefaultQueryHint(Query::HINT_CUSTOM_OUTPUT_WALKER, StatementListSqlWalkerStub::class);

        self::assertSame(3, $sut->getTotalItems());
    }

    public function testGetTotalItemsInLargeDatasetSucceedsWithListParameter(): void
    {
        $sut = $this->createLargeDatasetPaginator();
        $sut->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder
                ->where('i.title IN (:titles)')
                ->setParameter('titles', ['title-1', 'title-3']);
        });

        self::assertSame(1000, $sut->getTotalItems());
    }

    public function testGetTotalItemsInLargeDatasetThrowsWhenParameterIsNotBound(): void
    {
        $sut = $this->createLargeDatasetPaginator();
        $sut->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder->where('i.title = :title');
        });
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage(
            'Too few parameters: the query defines 1 parameters but you only bound 0'
        );

        $sut->getTotalItems();
    }

    public function testGetTotalItemsReturnsNumberOfDifferentItemsWhenJoinRepeatsRows(): void
    {
        $entityManager = $this->getEntityManager();
        self::createItemsTable($entityManager);
        self::createParentsTable($entityManager);
        $firstItem = self::addItemToTable($entityManager, 'title-1');
        $secondItem = self::addItemToTable($entityManager, 'title-2');
        self::addChildItemToTable($entityManager, 'child-1', $firstItem);
        self::addChildItemToTable($entityManager, 'child-2', $firstItem);
        self::addChildItemToTable($entityManager, 'child-3', $secondItem);
        $sut = new DoctrineOrmLengthAwarePaginator(Pagination::create(1, 15), $entityManager, Item::class, 'i');
        $sut->setCommonCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder
                ->join(ChildItem::class, 'ci')
                ->where('ci.item = i');
        });

        self::assertSame(2, $sut->getTotalItems());
    }

    /**
     * @param class-string $from
     */
    #[DataProvider('providePaginatorData')]
    public function testPaginator(
        PaginationInterface $pagination,
        string $from,
        string $fromAlias,
        ?string $indexBy,
        callable $setup,
        callable $assert,
    ): void {
        $entityManager = $this->getEntityManager();
        $paginator = new DoctrineOrmLengthAwarePaginator($pagination, $entityManager, $from, $fromAlias, $indexBy);
        $paginator->setLargeDatasetEnabled();

        $setup($entityManager, $paginator);
        $assert($paginator);
    }

    private function createLargeDatasetPaginator(): DoctrineOrmLengthAwarePaginator
    {
        $entityManager = $this->getEntityManager(
            new RowsEstimateDriverStub(self::createSqlitePlatform(), 1000)
        );
        self::createItemsTable($entityManager);
        self::addItemToTable($entityManager, 'title-1', Status::Active);
        self::addItemToTable($entityManager, 'title-2', Status::Active);
        self::addItemToTable($entityManager, 'title-2', Status::Inactive);
        $paginator = new DoctrineOrmLengthAwarePaginator(
            Pagination::create(1, 1),
            $entityManager,
            Item::class,
            'i'
        );
        $paginator->setLargeDatasetEnabled();
        $paginator->setLargeDatasetPaginationPreciseResultsLimit(100);

        return $paginator;
    }
}
