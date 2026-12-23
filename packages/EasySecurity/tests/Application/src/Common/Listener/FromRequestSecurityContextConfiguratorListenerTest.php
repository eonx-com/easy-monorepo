<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\Common\Listener;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;

final class FromRequestSecurityContextConfiguratorListenerTest extends AbstractApplicationTestCase
{
    public function testSubRequestKeepsSecurityContextOfMainRequest(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/sub-request',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        self::assertSame([
            'context_user' => 'some-symfony-user',
        ], self::decodeResponse($response));
    }
}
