<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Laravel;

use EonX\EasySecurity\Authorization\Provider\AuthorizationMatrixProviderInterface;
use EonX\EasySecurity\Tests\Stub\ServiceProvider\RolesAndPermissionsServiceProvider;

final class AuthorizationMatrixProviderTest extends AbstractLaravelTestCase
{
    public function testRolesAndPermissionsProvidersInjected(): void
    {
        $app = $this->getApplication([RolesAndPermissionsServiceProvider::class]);

        $authorizationMatrix = $app->make(AuthorizationMatrixProviderInterface::class);

        self::assertTrue($authorizationMatrix->isRole('role'));
        self::assertTrue($authorizationMatrix->isPermission('permission'));
    }
}
