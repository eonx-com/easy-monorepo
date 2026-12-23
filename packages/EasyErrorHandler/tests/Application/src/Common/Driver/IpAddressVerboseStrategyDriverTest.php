<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Driver;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;

final class IpAddressVerboseStrategyDriverTest extends AbstractApplicationTestCase
{
    public function testIsVerboseOnlyForConfiguredIpAddress(): void
    {
        self::bootKernel(['environment' => 'ip_address_driver']);

        $verboseResponse = self::request('/failures/unexpected', server: ['REMOTE_ADDR' => '10.0.0.1']);
        $shortResponse = self::request('/failures/unexpected', server: ['REMOTE_ADDR' => '10.0.0.2']);

        self::assertSame(
            ['custom_code', 'custom_exception', 'custom_message', 'custom_time'],
            \array_keys(self::getResponseData($verboseResponse))
        );
        self::assertSame(
            ['custom_code', 'custom_message', 'custom_time'],
            \array_keys(self::getResponseData($shortResponse))
        );
    }
}
