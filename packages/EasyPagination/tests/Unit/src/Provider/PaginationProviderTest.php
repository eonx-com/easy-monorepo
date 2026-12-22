<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Provider;

use EonX\EasyPagination\Exception\NoPaginationResolverSetException;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Provider\PaginationProvider;
use EonX\EasyPagination\Provider\PaginationProviderInterface;
use EonX\EasyPagination\Tests\Unit\AbstractUnitTestCase;

final class PaginationProviderTest extends AbstractUnitTestCase
{
    public function testGetPaginationCallsResolverOnce(): void
    {
        $sut = new PaginationProvider($this->createConfig());
        $sut->setResolver(static fn(): Pagination => new Pagination(1, 15));

        $result = $sut->getPagination();

        self::assertSame($result, $sut->getPagination());
    }

    public function testGetPaginationThrowsWithoutResolver(): void
    {
        $sut = new PaginationProvider($this->createConfig());
        $this->expectException(NoPaginationResolverSetException::class);
        $this->expectExceptionMessage(\sprintf(
            'No pagination resolver set on provider. Use %s::setResolver().',
            PaginationProviderInterface::class
        ));

        $sut->getPagination();
    }
}
