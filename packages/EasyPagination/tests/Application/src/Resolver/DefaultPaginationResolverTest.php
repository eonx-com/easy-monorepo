<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Application\Resolver;

use EonX\EasyPagination\Tests\Application\AbstractApplicationTestCase;

final class DefaultPaginationResolverTest extends AbstractApplicationTestCase
{
    public function testItIgnoresRequestWhenDefaultResolverIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_default_resolver_disabled',
        ]);

        $result = self::requestPagination('/pagination?some-page=2&some-per-page=30');

        self::assertSame([
            'nextPageUrl' => '?some-page=4&some-per-page=25',
            'page' => 3,
            'pageAttribute' => 'some-page',
            'perPage' => 25,
            'perPageAttribute' => 'some-per-page',
        ], $result);
    }
}
