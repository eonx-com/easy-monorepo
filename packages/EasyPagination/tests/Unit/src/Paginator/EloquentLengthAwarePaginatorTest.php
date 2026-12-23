<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Paginator;

use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Pagination\PaginationInterface;
use EonX\EasyPagination\Paginator\EloquentLengthAwarePaginator;
use EonX\EasyPagination\Tests\Stub\Model\ChildItemModel;
use EonX\EasyPagination\Tests\Stub\Model\ItemModel;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;

final class EloquentLengthAwarePaginatorTest extends AbstractEloquentPaginatorTestCase
{
    /**
     * @see testGetItemsReturnsRequestedPage
     */
    public static function provideJoins(): iterable
    {
        yield 'No joins' => [
            'configure' => static function (): void {},
            'expectedQueriesCount' => 1,
        ];

        yield 'Joins in query' => [
            'configure' => static function (EloquentLengthAwarePaginator $paginator): void {
                $paginator->hasJoinsInQuery();
            },
            'expectedQueriesCount' => 2,
        ];

        yield 'Joins in query turned off' => [
            'configure' => static function (EloquentLengthAwarePaginator $paginator): void {
                $paginator->hasJoinsInQuery();
                $paginator->hasJoinsInQuery(false);
            },
            'expectedQueriesCount' => 1,
        ];
    }

    /**
     * @see testPaginator
     */
    public static function providePaginatorData(): iterable
    {
        yield 'Default 0 items' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model): void {
                self::createItemsTable($model);
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
                self::assertEquals(0, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
            },
        ];

        yield 'High pagination when no items in db' => [
            Pagination::create(10, 15),
            new ItemModel(),
            function (Model $model): void {
                self::createItemsTable($model);
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                self::assertEmpty($paginator->getItems());
                self::assertEquals(0, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
            },
        ];

        yield 'Default 1 item' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model): void {
                self::createItemsTable($model);

                new ItemModel(['title' => 'my-title'])->save();
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
            },
        ];

        yield '2 items filter 1' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model, EloquentLengthAwarePaginator $paginator): void {
                self::createItemsTable($model);

                new ItemModel(['title' => 'my-title'])->save();
                new ItemModel(['title' => 'my-title-1'])->save();

                $paginator->setFilterCriteria(static function (Builder $queryBuilder): void {
                    $queryBuilder->where('title', 'my-title-1');
                });
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                self::assertCount(1, $paginator->getItems());
                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
            },
        ];

        yield '1 item select everything by default' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model): void {
                self::createItemsTable($model);

                new ItemModel(['title' => 'my-title'])->save();
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
                self::assertCount(1, $paginator->getItems());
                self::assertInstanceOf(ItemModel::class, $item);
                self::assertEquals(1, $item->id);
                self::assertEquals('my-title', $item->title);
            },
        ];

        yield '1 item select everything explicitly' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model, EloquentLengthAwarePaginator $paginator): void {
                self::createItemsTable($model);

                new ItemModel(['title' => 'my-title'])->save();

                $paginator->setSelect('*');
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
                self::assertCount(1, $paginator->getItems());
                self::assertInstanceOf(ItemModel::class, $item);
                self::assertEquals(1, $item->id);
                self::assertEquals('my-title', $item->title);
            },
        ];

        yield '1 item select only title' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model, EloquentLengthAwarePaginator $paginator): void {
                self::createItemsTable($model);

                new ItemModel(['title' => 'my-title'])->save();

                $paginator->setSelect('title');
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
                self::assertCount(1, $paginator->getItems());
                self::assertInstanceOf(ItemModel::class, $item);
                self::assertNull($item->id);
                self::assertEquals('my-title', $item->title);
            },
        ];

        yield '1 item transform entity to array' => [
            Pagination::create(1, 15),
            new ItemModel(),
            function (Model $model, EloquentLengthAwarePaginator $paginator): void {
                self::createItemsTable($model);

                new ItemModel(['title' => 'my-title'])->save();

                $paginator->setTransformer(static fn(ItemModel $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                ]);
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                $item = $paginator->getItems()[0] ?? null;

                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
                self::assertCount(1, $paginator->getItems());
                self::assertIsArray($item);
                self::assertEquals(1, $item['id']);
                self::assertEquals('my-title', $item['title']);
            },
        ];

        yield 'Paginate children of item by title' => [
            Pagination::create(1, 15),
            new ChildItemModel(),
            function (Model $model, EloquentLengthAwarePaginator $paginator): void {
                self::createItemsTable($model);
                self::createChildItemsTable($model);

                new ItemModel(['title' => 'my-parent'])->save();
                new ChildItemModel([
                    'child_title' => 'my-child',
                    'item_id' => 1,
                ])->save();

                $paginator->hasJoinsInQuery();
                $paginator->setCommonCriteria(static function (Builder $queryBuilder): void {
                    $queryBuilder->join('items', 'items.title', '=', 'my-parent');
                });
                $paginator->setGetItemsCriteria(static function (Builder $queryBuilder): void {
                    $queryBuilder->with('item');
                });
            },
            static function (EloquentLengthAwarePaginator $paginator): void {
                $childItem = $paginator->getItems()[0] ?? null;

                self::assertEquals(1, $paginator->getTotalItems());
                self::assertEquals(1, $paginator->getTotalPages());
                self::assertCount(1, $paginator->getItems());
                self::assertInstanceOf(ChildItemModel::class, $childItem);
                self::assertInstanceOf(ItemModel::class, $childItem->item);
                self::assertEquals(1, $childItem->id);
                self::assertEquals(1, $childItem->item->id);
                self::assertEquals('my-parent', $childItem->item->title);
                self::assertEquals('my-child', $childItem->child_title);
            },
        ];
    }

    #[DataProvider('provideJoins')]
    public function testGetItemsReturnsRequestedPage(callable $configure, int $expectedQueriesCount): void
    {
        $sut = $this->createPaginatorWithSixItems();
        $configure($sut);
        $model = new ItemModel();
        $connection = $model->getConnection();
        $connection->enableQueryLog();

        $result = $sut->getItems();

        self::assertSame(['title-2', 'title-1'], \array_column($result, 'title'));
        self::assertCount($expectedQueriesCount, $connection->getQueryLog());
    }

    public function testGetTotalItemsCountsItemsOnce(): void
    {
        $sut = $this->createPaginatorWithSixItems();
        $model = new ItemModel();
        $connection = $model->getConnection();
        $connection->enableQueryLog();

        $firstResult = $sut->getTotalItems();
        $secondResult = $sut->getTotalItems();

        self::assertSame(4, $firstResult);
        self::assertSame(4, $secondResult);
        self::assertCount(1, $connection->getQueryLog());
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    #[DataProvider('providePaginatorData')]
    public function testPaginator(
        PaginationInterface $pagination,
        Model $model,
        callable $setup,
        callable $assert,
    ): void {
        $this->setUpConnectionResolver();

        $paginator = new EloquentLengthAwarePaginator($pagination, $model);

        $setup($model, $paginator);
        $assert($paginator);
    }

    public function testSetPrimaryKeyIndexSucceeds(): void
    {
        $sut = $this->createPaginatorWithSixItems();
        $sut->hasJoinsInQuery();
        $model = new ItemModel();
        $connection = $model->getConnection();
        $connection->enableQueryLog();

        $sut->setPrimaryKeyIndex('title');

        self::assertSame(['title-2', 'title-1'], \array_column($sut->getItems(), 'title'));
        self::assertSame(['title-6', 'title-2', 'title-1'], $connection->getQueryLog()[1]['bindings']);
    }

    private function createPaginatorWithSixItems(): EloquentLengthAwarePaginator
    {
        $this->setUpConnectionResolver();
        self::createItemsTable(new ItemModel());

        foreach (['title-1', 'title-2', 'title-3', 'title-4', 'title-5', 'title-6'] as $title) {
            new ItemModel(['title' => $title])->save();
        }

        $paginator = new EloquentLengthAwarePaginator(Pagination::create(2, 2), new ItemModel());
        $paginator->setCommonCriteria(static function (Builder $queryBuilder): void {
            $queryBuilder->where('title', '<>', 'title-6');
        });
        $paginator->setFilterCriteria(static function (Builder $queryBuilder): void {
            $queryBuilder->where('title', '<>', 'title-5');
        });
        $paginator->setGetItemsCriteria(static function (Builder $queryBuilder): void {
            $queryBuilder->orderBy('title', 'desc');
        });

        return $paginator;
    }

    private function setUpConnectionResolver(): void
    {
        $connectionResolver = new ConnectionResolver([
            'default' => $this->getEloquentConnection(),
        ]);
        $connectionResolver->setDefaultConnection('default');

        Model::setConnectionResolver($connectionResolver);
    }
}
