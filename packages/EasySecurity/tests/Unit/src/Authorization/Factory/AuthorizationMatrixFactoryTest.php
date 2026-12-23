<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Authorization\Factory;

use EonX\EasySecurity\Authorization\Factory\AuthorizationMatrixFactory;
use EonX\EasySecurity\Authorization\Factory\AuthorizationMatrixFactoryInterface;
use EonX\EasySecurity\Tests\Stub\Provider\AuthorizationPermissionsProviderStub;
use EonX\EasySecurity\Tests\Stub\Provider\AuthorizationRolesProviderStub;
use EonX\EasySecurity\Tests\Unit\AbstractSymfonyTestCase;

final class AuthorizationMatrixFactoryTest extends AbstractSymfonyTestCase
{
    public function testCreateCollectsRolesAndPermissionsOfAllProviders(): void
    {
        $factory = new AuthorizationMatrixFactory(
            [
                new AuthorizationRolesProviderStub(['some-role', 'another-role']),
                new AuthorizationRolesProviderStub(['third-role']),
            ],
            [
                new AuthorizationPermissionsProviderStub(['some-permission', 'another-permission']),
                new AuthorizationPermissionsProviderStub(['third-permission']),
            ]
        );

        $matrix = $factory->create();

        self::assertSame(['some-role', 'another-role', 'third-role'], \array_keys($matrix->getRoles()));
        self::assertSame(
            ['some-permission', 'another-permission', 'third-permission'],
            \array_keys($matrix->getPermissions())
        );
    }

    public function testRolesAndPermissionsProvidersInjected(): void
    {
        $kernel = $this->getKernel([__DIR__ . '/../../../../Fixture/config/authorization_roles_permissions.php']);
        /** @var \EonX\EasySecurity\Authorization\Factory\AuthorizationMatrixFactoryInterface $authorizationMatrixFactory */
        $authorizationMatrixFactory = $kernel->getContainer()
            ->get(AuthorizationMatrixFactoryInterface::class);
        $authorizationMatrix = $authorizationMatrixFactory->create();

        self::assertTrue($authorizationMatrix->isRole('role'));
        self::assertTrue($authorizationMatrix->isPermission('permission'));
    }
}
