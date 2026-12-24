<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Aws\Listener;

use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyServerless\Tests\Fixture\App\Listener\RequestListener;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class TrustApiGatewayProxyRequestListenerTest extends AbstractApplicationTestCase
{
    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testSourceIpIsTrustedBeforeListenersOfApplication(): void
    {
        self::handleHttpEvent('/cookies', [
            'requestContext' => [
                'identity' => [
                    'sourceIp' => '1.2.3.4',
                ],
            ],
        ]);

        self::assertSame(['1.2.3.4'], self::getService(RequestListener::class)->getTrustedProxies());
    }
}
