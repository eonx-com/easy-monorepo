<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Paginator;

use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Paginator\IterableLengthAwarePaginator;
use EonX\EasyPagination\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class IterableLengthAwarePaginatorTest extends AbstractUnitTestCase
{
    /**
     * @see testToArraySucceeds
     */
    public static function providePages(): iterable
    {
        yield 'Second page' => [
            'page' => 2,
            'expectedPagination' => [
                'firstPageUrl' => '?page=1&perPage=2',
                'hasNextPage' => true,
                'hasPreviousPage' => true,
                'lastPageUrl' => '?page=5&perPage=2',
                'nextPageUrl' => '?page=3&perPage=2',
                'page' => 2,
                'perPage' => 2,
                'previousPageUrl' => '?page=1&perPage=2',
                'totalPages' => 5,
            ],
        ];

        yield 'Last page' => [
            'page' => 5,
            'expectedPagination' => [
                'firstPageUrl' => '?page=1&perPage=2',
                'hasNextPage' => false,
                'hasPreviousPage' => true,
                'lastPageUrl' => '?page=5&perPage=2',
                'nextPageUrl' => '?page=6&perPage=2',
                'page' => 5,
                'perPage' => 2,
                'previousPageUrl' => '?page=4&perPage=2',
                'totalPages' => 5,
            ],
        ];
    }

    /**
     * @see testUrls
     */
    public static function provideUrlsData(): iterable
    {
        yield 'Prev: no, Next: yes' => [
            10,
            new Pagination(1, 5),
            '?page=1&perPage=5',
            '?page=2&perPage=5',
        ];

        yield 'Prev: yes, Next: yes' => [10, new Pagination(2, 2), '?page=1&perPage=2', '?page=3&perPage=2'];

        yield 'Prev: yes, Next: yes (with query)' => [
            10,
            new Pagination(2, 2, null, null, '/?arr=1'),
            '?arr=1&page=1&perPage=2',
            '?arr=1&page=3&perPage=2',
        ];

        yield 'Prev: yes, Next: yes (with fragment)' => [
            10,
            new Pagination(2, 2, null, null, '/#frag'),
            '?page=1&perPage=2#frag',
            '?page=3&perPage=2#frag',
        ];

        yield 'Prev: yes, Next: yes (with query, fragment)' => [
            10,
            new Pagination(2, 2, null, null, '/?myAttr=1#frag'),
            '?myAttr=1&page=1&perPage=2#frag',
            '?myAttr=1&page=3&perPage=2#frag',
        ];

        yield 'Prev: yes, Next: yes (with scheme, host, query, fragment)' => [
            10,
            new Pagination(2, 2, null, null, 'http://eonx.com/?myAttr=1#frag'),
            'http://eonx.com?myAttr=1&page=1&perPage=2#frag',
            'http://eonx.com?myAttr=1&page=3&perPage=2#frag',
        ];
    }

    public function testGetTotalPagesSucceedsWithPageSizeBelowOne(): void
    {
        $paginator = new IterableLengthAwarePaginator(new Pagination(1, 0), [], 10);

        self::assertSame(10, $paginator->getTotalPages());
    }

    public function testPaginator(): void
    {
        $paginator = new IterableLengthAwarePaginator(new Pagination(1, 15), [], 10);

        self::assertEquals([], $paginator->getItems());
        self::assertEquals(10, $paginator->getTotalItems());
        self::assertFalse($paginator->hasPreviousPage());
        self::assertFalse($paginator->hasNextPage());
    }

    #[DataProvider('providePages')]
    public function testToArraySucceeds(int $page, array $expectedPagination): void
    {
        $paginator = new IterableLengthAwarePaginator(new Pagination($page, 2), ['some-item', 'another-item'], 9);

        self::assertEquals([
            'items' => ['some-item', 'another-item'],
            'pagination' => $expectedPagination,
        ], $paginator->toArray());
    }

    #[DataProvider('provideUrlsData')]
    public function testUrls(
        int $total,
        Pagination $pagination,
        ?string $previousUrl = null,
        ?string $nextUrl = null,
    ): void {
        $paginator = new IterableLengthAwarePaginator($pagination, [], $total);

        self::assertEquals($previousUrl, $paginator->getPreviousPageUrl());
        self::assertEquals($nextUrl, $paginator->getNextPageUrl());
    }
}
