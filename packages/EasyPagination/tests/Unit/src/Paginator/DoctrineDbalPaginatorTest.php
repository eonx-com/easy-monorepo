<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Paginator;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Pagination\PaginationInterface;
use EonX\EasyPagination\Paginator\DoctrineDbalPaginator;
use EonX\EasyPagination\Tests\Stub\Driver\RowsEstimateDriverStub;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;
use Symfony\Component\Uid\Uuid;

final class DoctrineDbalPaginatorTest extends AbstractDoctrineDbalPaginatorTestCase
{
    /**
     * @see testPaginator
     */
    public static function providePaginatorData(): iterable
    {
        $childItemId = Uuid::v6();

        yield 'Default 0 items' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection): void {
                self::createItemsTable($connection);
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
            },
        ];

        yield 'Default 0 items with fromAlias' => [
            Pagination::create(1, 15),
            'items',
            'i',
            function (Connection $connection): void {
                self::createItemsTable($connection);
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
            },
        ];

        yield 'High pagination when no items in db' => [
            Pagination::create(10, 15),
            'items',
            null,
            function (Connection $connection): void {
                self::createItemsTable($connection);
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
            },
        ];

        yield 'Default 1 item' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
            },
        ];

        yield 'Default 1 item with fromAlias' => [
            Pagination::create(1, 15),
            'items',
            'i',
            function (Connection $connection): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
            },
        ];

        yield '2 items filter 1' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');
                self::addItemToTable($connection, 'my-title-1');

                $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder
                        ->where('title = :title')
                        ->setParameter('title', 'my-title-1');
                });
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
            },
        ];

        yield '2 items filter 1 with fromAlias' => [
            Pagination::create(1, 15),
            'items',
            'i',
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');
                self::addItemToTable($connection, 'my-title-1');

                $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder
                        ->where('i.title = :title')
                        ->setParameter('title', 'my-title-1');
                });
            },
            static function (DoctrineDbalPaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
            },
        ];

        yield '1 item select everything by default' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertArrayHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item select everything by default with fromAlias' => [
            Pagination::create(1, 15),
            'items',
            'i',
            function (Connection $connection): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertArrayHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item select everything explicitly' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');

                $paginator->setSelect('*');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertArrayHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item select everything explicitly with fromAlias' => [
            Pagination::create(1, 15),
            'items',
            'i',
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');

                $paginator->setSelect('*');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertArrayHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item select only title' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');

                $paginator->setSelect('title');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertArrayNotHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item select only title with fromAlias' => [
            Pagination::create(1, 15),
            'items',
            'i',
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');

                $paginator->setSelect('title');
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertArrayNotHasKey('id', $item);
                self::assertArrayHasKey('title', $item);
            },
        ];

        yield '1 item transform array to object' => [
            Pagination::create(1, 15),
            'items',
            null,
            function (Connection $connection, DoctrineDbalPaginator $paginator): void {
                self::createItemsTable($connection);
                self::addItemToTable($connection, 'my-title');

                $paginator->setTransformer(static function (array $item): stdClass {
                    $obj = new stdClass();

                    foreach ($item as $key => $value) {
                        $obj->{$key} = $value;
                    }

                    return $obj;
                });
            },
            static function (DoctrineDbalPaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertCount(1, $paginator->getItems());
                self::assertInstanceOf(stdClass::class, $item);
                self::assertEquals(1, $item->id);
                self::assertEquals('my-title', $item->title);
            },
        ];

        yield 'Paginate children of item by title' => [
            Pagination::create(1, 15),
            'child_items',
            'ci',
            function (Connection $connection, DoctrineDbalPaginator $paginator) use ($childItemId): void {
                self::createItemsTable($connection);
                self::createChildItemsTable($connection);
                self::addItemToTable($connection, 'my-parent');
                self::addChildItemToTable($connection, 'my-child', $childItemId);

                $paginator->hasJoinsInQuery();
                $paginator->setCommonCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder
                        ->join('ci', 'items', 'i', 'i.title = :title')
                        ->setParameter('title', 'my-parent');
                });
                $paginator->setGetItemsCriteria(static function (QueryBuilder $queryBuilder): void {
                    $queryBuilder->addSelect('i.*');
                });
            },
            static function (DoctrineDbalPaginator $paginator) use ($childItemId): void {
                $item = (array) ($paginator->getItems()[0] ?? []);

                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $item['id']);
                self::assertEquals($childItemId, $item['item_id']);
                self::assertEquals('my-parent', $item['title']);
                self::assertEquals('my-child', $item['child_title']);
            },
        ];
    }

    /**
     * @see testPaginatorBindsPrimaryKeysOfJoinedQuery
     */
    public static function provideStringPrimaryKeys(): iterable
    {
        yield 'a key with SQL in it' => [
            'ownKey' => '0) OR (1=1',
        ];

        yield 'a UUID key' => [
            'ownKey' => '0f8fad5b-d9cb-469f-a165-70867728950e',
        ];
    }

    public function testGetItemsSendsOneQueryWhenNoPrimaryKeysMatch(): void
    {
        $driver = new RowsEstimateDriverStub(self::createSqlitePlatform());
        $connection = $this->getDoctrineDbalConnection($driver);
        self::createItemsTable($connection);
        self::addItemToTable($connection, 'my-title');
        $paginator = new DoctrineDbalPaginator(Pagination::create(1, 15), $connection, 'items', 'i');
        $paginator->hasJoinsInQuery();
        $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder->where("i.title = 'my-title-1'");
        });
        $driver->resetQueries();

        $result = $paginator->getItems();

        self::assertSame([], $result);
        self::assertCount(1, $driver->getQueries());
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    #[DataProvider('providePaginatorData')]
    public function testPaginator(
        PaginationInterface $pagination,
        string $from,
        ?string $fromAlias,
        callable $setup,
        callable $assert,
    ): void {
        $connection = $this->getDoctrineDbalConnection();
        $paginator = new DoctrineDbalPaginator($pagination, $connection, $from, $fromAlias);

        $setup($connection, $paginator);
        $assert($paginator);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    #[DataProvider('provideStringPrimaryKeys')]
    public function testPaginatorBindsPrimaryKeysOfJoinedQuery(string $ownKey): void
    {
        $connection = $this->getDoctrineDbalConnection();
        $connection->executeStatement('CREATE TABLE owners (id VARCHAR(255) PRIMARY KEY)');
        $connection->executeStatement('CREATE TABLE documents (id VARCHAR(255) PRIMARY KEY, owner_id VARCHAR(255))');
        $connection->insert('owners', ['id' => 'alice']);
        $connection->insert('owners', ['id' => 'mallory']);
        $connection->insert('documents', ['id' => 'alice-document', 'owner_id' => 'alice']);
        $connection->insert('documents', ['id' => $ownKey, 'owner_id' => 'mallory']);
        $paginator = new DoctrineDbalPaginator(Pagination::create(1, 15), $connection, 'documents', 'd');
        $paginator->hasJoinsInQuery();
        $paginator->setCommonCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder->join('d', 'owners', 'o', 'o.id = d.owner_id');
        });
        $paginator->setFilterCriteria(static function (QueryBuilder $queryBuilder): void {
            $queryBuilder
                ->where('o.id = :owner')
                ->setParameter('owner', 'mallory');
        });

        $result = $paginator->getItems();

        self::assertSame([$ownKey], \array_column($result, 'id'));
    }
}
