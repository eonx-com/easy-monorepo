<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\SymfonySecurity\Voter;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;

final class PermissionVoterTest extends AbstractApplicationTestCase
{
    public function testPermissionExpressionDeniesAccessWithoutPermission(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/permission',
            ApiKeySecurityContextConfigurator::API_KEY_NOT_SYMFONY_USER
        );

        self::assertSame(403, $response->getStatusCode());
    }

    public function testPermissionExpressionGrantsAccessWithPermission(): void
    {
        $response = self::requestWithApiKey(
            self::createClient(),
            '/api/permission',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        self::assertSame(200, $response->getStatusCode());
    }

    public function testPermissionIsNotKeptForNextRequest(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $firstResponse = self::requestWithApiKey(
            $client,
            '/api/permission',
            ApiKeySecurityContextConfigurator::API_KEY_FULL
        );

        $secondResponse = self::requestWithApiKey(
            $client,
            '/api/permission',
            ApiKeySecurityContextConfigurator::API_KEY_NOT_SYMFONY_USER
        );

        self::assertSame(200, $firstResponse->getStatusCode());
        self::assertSame(403, $secondResponse->getStatusCode());
    }
}
