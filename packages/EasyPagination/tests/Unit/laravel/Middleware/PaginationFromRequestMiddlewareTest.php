<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Laravel\Middleware;

use EonX\EasyPagination\Laravel\Middleware\PaginationFromRequestMiddleware;
use EonX\EasyPagination\Pagination\PaginationInterface;
use EonX\EasyPagination\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Http\Request;

final class PaginationFromRequestMiddlewareTest extends AbstractLaravelTestCase
{
    public function testItResolvesPaginationFromRequest(): void
    {
        $app = $this->getApplication(config: [
            'easy-pagination.pagination' => [
                'page_attribute' => 'some-page',
                'page_default' => 3,
                'per_page_attribute' => 'some-per-page',
                'per_page_default' => 25,
            ],
            'easy-pagination.use_default_resolver' => false,
        ]);
        $router = $app->make('router');
        $router->get('/items', static fn(PaginationInterface $pagination): string => $pagination->getUrl(
            $pagination->getPage() + 1
        ))
            ->middleware(PaginationFromRequestMiddleware::class);

        $response = $router->dispatch(Request::create('/items?some-page=5&some-per-page=30'));

        self::assertSame('http://localhost/items?some-page=6&some-per-page=30', $response->getContent());
    }
}
