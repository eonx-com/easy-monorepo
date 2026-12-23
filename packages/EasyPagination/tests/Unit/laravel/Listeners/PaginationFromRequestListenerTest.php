<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Laravel\Listeners;

use EonX\EasyPagination\Pagination\StatelessPagination;
use EonX\EasyPagination\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Http\Request;

final class PaginationFromRequestListenerTest extends AbstractLaravelTestCase
{
    public function testItResolvesPaginationFromEachRequest(): void
    {
        $app = $this->getApplication(config: [
            'easy-pagination.pagination' => [
                'page_attribute' => 'some-page',
                'page_default' => 3,
                'per_page_attribute' => 'some-per-page',
                'per_page_default' => 25,
            ],
        ]);
        $router = $app->make('router');
        $router->get('/items', static fn(StatelessPagination $pagination): string => $pagination->getUrl(
            $pagination->getPage() + 1
        ));

        $firstResponse = $router->dispatch(Request::create('/items?some-page=5&some-per-page=30'));
        $secondResponse = $router->dispatch(Request::create('/items'));

        self::assertSame('http://localhost/items?some-page=6&some-per-page=30', $firstResponse->getContent());
        self::assertSame('http://localhost/items?some-page=4&some-per-page=25', $secondResponse->getContent());
    }
}
