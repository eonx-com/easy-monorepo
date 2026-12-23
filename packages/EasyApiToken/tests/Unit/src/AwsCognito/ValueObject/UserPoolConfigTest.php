<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\AwsCognito\ValueObject;

use EonX\EasyApiToken\AwsCognito\ValueObject\UserPoolConfig;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;

final class UserPoolConfigTest extends AbstractUnitTestCase
{
    public function testGetters(): void
    {
        $sut = new UserPoolConfig('some-app-client-id', 'ap-southeast-2', 'some-user-pool-id');

        self::assertSame('some-app-client-id', $sut->getAppClientId());
        self::assertSame('ap-southeast-2', $sut->getRegion());
        self::assertSame('some-user-pool-id', $sut->getUserPoolId());
        self::assertSame(
            'https://cognito-idp.ap-southeast-2.amazonaws.com/some-user-pool-id',
            $sut->getIssuingUrl()
        );
        self::assertSame(
            'https://cognito-idp.ap-southeast-2.amazonaws.com/some-user-pool-id/.well-known/jwks.json',
            $sut->getJwksUrl()
        );
    }
}
