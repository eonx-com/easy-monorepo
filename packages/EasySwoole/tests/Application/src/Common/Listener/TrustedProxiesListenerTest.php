<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Listener;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

final class TrustedProxiesListenerTest extends AbstractApplicationTestCase
{
    /**
     * @see testItSetsTrustedProxies
     */
    public static function provideEnvironments(): iterable
    {
        yield 'configured proxies' => [
            'environment' => 'trusted_proxies',
            'expectedTrustedProxies' => ['10.0.0.1', '10.0.0.2'],
            'expectedClientIp' => '10.0.0.3',
        ];

        yield 'no proxies' => [
            'environment' => 'test',
            'expectedTrustedProxies' => [],
            'expectedClientIp' => '10.0.0.2',
        ];
    }

    #[DataProvider('provideEnvironments')]
    public function testItSetsTrustedProxies(
        string $environment,
        array $expectedTrustedProxies,
        string $expectedClientIp,
    ): void {
        $kernel = self::bootKernel(['environment' => $environment]);
        $request = self::createEasySwooleRequest('/some-text', [
            'HTTP_X_FORWARDED_FOR' => '10.0.0.3',
            'REMOTE_ADDR' => '10.0.0.2',
        ]);
        // The Symfony kernel sets the trusted proxies at boot too
        Request::setTrustedProxies([], 0);

        $kernel->handle($request);

        self::assertSame($expectedTrustedProxies, Request::getTrustedProxies());
        self::assertSame($expectedClientIp, $request->getClientIp());
    }
}
