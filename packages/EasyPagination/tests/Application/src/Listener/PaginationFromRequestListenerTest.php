<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Application\Listener;

use EonX\EasyPagination\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyPagination\Tests\Fixture\App\Listener\PageFromPaginationListener;
use Symfony\Component\HttpFoundation\Request;

final class PaginationFromRequestListenerTest extends AbstractApplicationTestCase
{
    public function testItResolvesPaginationBeforeOtherRequestListeners(): void
    {
        /** @var \Symfony\Component\HttpKernel\KernelInterface $kernel */
        $kernel = self::bootKernel();
        $request = Request::create('/pagination?page=2');

        $kernel->handle($request);

        self::assertSame(2, $request->attributes->get(PageFromPaginationListener::ATTRIBUTE));
    }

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

    public function testItUsesConfiguredPagination(): void
    {
        self::bootKernel([
            'environment' => 'test_custom_pagination',
        ]);

        $firstResult = self::requestPagination('/pagination?some-page=5&some-per-page=71');
        $secondResult = self::requestPagination('/pagination?page=5&perPage=30');

        self::assertSame([
            'nextPageUrl' => 'http://localhost/pagination?some-page=6&some-per-page=70',
            'page' => 5,
            'pageAttribute' => 'some-page',
            'perPage' => 70,
            'perPageAttribute' => 'some-per-page',
        ], $firstResult);
        self::assertSame([
            'nextPageUrl' => 'http://localhost/pagination?page=5&perPage=30&some-page=4&some-per-page=25',
            'page' => 3,
            'pageAttribute' => 'some-page',
            'perPage' => 25,
            'perPageAttribute' => 'some-per-page',
        ], $secondResult);
    }
}
