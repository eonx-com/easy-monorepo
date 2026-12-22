<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Pagination;

use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Pagination\StatelessPagination;
use EonX\EasyPagination\Provider\PaginationProvider;
use EonX\EasyPagination\Tests\Unit\AbstractUnitTestCase;
use Spatie\Url\Url;

final class StatelessPaginationTest extends AbstractUnitTestCase
{
    public function testItUsesCurrentPaginationOfProvider(): void
    {
        $provider = new PaginationProvider($this->createConfig());
        $provider->setResolver(static fn(): Pagination => new Pagination(1, 15));
        $sut = new StatelessPagination($provider);

        self::assertSame(1, $sut->getPage());

        $provider->setResolver(
            static fn(): Pagination => new Pagination(2, 30, 'some-page', 'some-per-page', '/items')
        );

        self::assertSame(2, $sut->getPage());
        self::assertSame('some-page', $sut->getPageAttribute());
        self::assertSame(30, $sut->getPerPage());
        self::assertSame('some-per-page', $sut->getPerPageAttribute());
        self::assertSame('/items?some-page=3&some-per-page=30', $sut->getUrl(3));
    }

    public function testSetUrlResolverSucceeds(): void
    {
        $provider = new PaginationProvider($this->createConfig());
        $provider->setResolver(static fn(): Pagination => new Pagination(1, 15));
        $sut = new StatelessPagination($provider);

        $sut->setUrlResolver(
            static fn(Url $url, Pagination $pagination, int $page): Url => $url->withPath('/items/' . $page)
        );

        self::assertSame('/items/2', $sut->getUrl(2));

        $sut->setUrlResolver();

        self::assertSame('?page=2&perPage=15', $sut->getUrl(2));
    }
}
