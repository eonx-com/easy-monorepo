<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Application\Listener;

use EonX\EasyPagination\Tests\Application\AbstractApplicationTestCase;

final class PaginationFromRequestListenerTest extends AbstractApplicationTestCase
{
    public function testItResolvesPaginationFromEachRequest(): void
    {
        self::bootKernel();

        $firstResult = self::requestPagination('/pagination?page=2&perPage=30&search=some-title');
        $secondResult = self::requestPagination('/pagination');

        self::assertSame([
            'nextPageUrl' => 'http://localhost/pagination?page=3&perPage=30&search=some-title',
            'page' => 2,
            'pageAttribute' => 'page',
            'perPage' => 30,
            'perPageAttribute' => 'perPage',
        ], $firstResult);
        self::assertSame([
            'nextPageUrl' => 'http://localhost/pagination?page=2&perPage=15',
            'page' => 1,
            'pageAttribute' => 'page',
            'perPage' => 15,
            'perPageAttribute' => 'perPage',
        ], $secondResult);
    }
}
