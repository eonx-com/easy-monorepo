<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\SymfonySecurity\Voter;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;

final class RoleVoterTest extends AbstractApplicationTestCase
{
    public function testRoleExpressionDeniesAccessWithoutRole(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/role',
            ApiKeySecurityContextConfigurator::API_KEY_NOT_SYMFONY_USER
        );

        self::assertSame(403, $response->getStatusCode());
    }

    public function testRoleExpressionGrantsAccessWithRole(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/role',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        self::assertSame(200, $response->getStatusCode());
    }
}
