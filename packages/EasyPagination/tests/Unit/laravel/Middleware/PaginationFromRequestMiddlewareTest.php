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
        $app = $this->getApplication(config: ['easy-pagination.use_default_resolver' => false]);
        $router = $app->make('router');
        $router->get('/items', static fn(PaginationInterface $pagination): string => $pagination->getUrl(
            $pagination->getPage() + 1
        ))
            ->middleware(PaginationFromRequestMiddleware::class);

        $response = $router->dispatch(Request::create('/items?page=2&perPage=30'));

        self::assertSame('http://localhost/items?page=3&perPage=30', $response->getContent());
    }
}
