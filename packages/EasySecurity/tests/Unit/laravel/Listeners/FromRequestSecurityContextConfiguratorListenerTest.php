<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Laravel\Listeners;

use EonX\EasyApiToken\Common\ValueObject\BasicAuth;
use EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface;
use EonX\EasySecurity\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

final class FromRequestSecurityContextConfiguratorListenerTest extends AbstractLaravelTestCase
{
    public function testMatchedRouteConfiguresSecurityContextFromItsRequest(): void
    {
        $app = $this->getApplication();
        $app->boot();
        $app->make('router')
            ->get('/some-path', static fn(): string => self::getUsername($app));

        $firstResponse = self::dispatch($app, 'Basic ' . \base64_encode('some-username:some-password'));
        $secondResponse = self::dispatch($app, 'Basic ' . \base64_encode('another-username:another-password'));
        $thirdResponse = self::dispatch($app, null);

        self::assertSame('some-username', $firstResponse);
        self::assertSame('another-username', $secondResponse);
        self::assertSame('no-token', $thirdResponse);
    }

    private static function dispatch(Application $app, ?string $authorization): string
    {
        $request = Request::create('/some-path');

        if ($authorization !== null) {
            $request->headers->set('Authorization', $authorization);
        }

        return (string) $app->make('router')
            ->dispatch($request)
            ->getContent();
    }

    private static function getUsername(Application $app): string
    {
        $token = $app->make(SecurityContextResolverInterface::class)
            ->resolveContext()
            ->getToken();

        return $token instanceof BasicAuth ? $token->getUsername() : 'no-token';
    }
}
