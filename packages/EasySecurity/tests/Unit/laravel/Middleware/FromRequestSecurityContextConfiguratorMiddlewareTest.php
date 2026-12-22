<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Laravel\Middleware;

use EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface;
use EonX\EasySecurity\Laravel\Middleware\FromRequestSecurityContextConfiguratorMiddleware;
use EonX\EasySecurity\Tests\Stub\Configurator\PermissionFromHeaderConfiguratorStub;
use EonX\EasySecurity\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;

final class FromRequestSecurityContextConfiguratorMiddlewareTest extends AbstractLaravelTestCase
{
    /**
     * @see testMiddlewareConfiguresSecurityContextFromRequest
     */
    public static function provideMiddlewareData(): iterable
    {
        yield 'Request with the header' => [
            'headers' => ['X-Some-Header' => 'some-value'],
            'expectedContent' => 'granted',
        ];

        yield 'Request without the header' => [
            'headers' => [],
            'expectedContent' => 'denied',
        ];
    }

    #[DataProvider('provideMiddlewareData')]
    public function testMiddlewareConfiguresSecurityContextFromRequest(array $headers, string $expectedContent): void
    {
        $app = $this->getApplication();
        $app->when(FromRequestSecurityContextConfiguratorMiddleware::class)
            ->needs('$configurators')
            ->give([new PermissionFromHeaderConfiguratorStub('some-permission', ['X-Some-Header'])]);
        $app->boot();
        $router = $app->make('router');
        $router
            ->get('/some-path', static fn(): string => $app->make(SecurityContextResolverInterface::class)
                ->resolveContext()
                ->hasPermission('some-permission') ? 'granted' : 'denied')
            ->middleware(FromRequestSecurityContextConfiguratorMiddleware::class);
        $request = Request::create('/some-path');
        $request->headers->add($headers);

        $response = $router->dispatch($request);

        self::assertSame($expectedContent, $response->getContent());
    }
}
