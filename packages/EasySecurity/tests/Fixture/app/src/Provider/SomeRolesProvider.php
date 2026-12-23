<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Provider;

use EonX\EasySecurity\Authorization\Provider\RolesProviderInterface;
use EonX\EasySecurity\Authorization\ValueObject\Role;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomePermission;
use EonX\EasySecurity\Tests\Fixture\App\Enum\SomeRole;

final class SomeRolesProvider implements RolesProviderInterface
{
    /**
     * @return \EonX\EasySecurity\Authorization\ValueObject\Role[]
     */
    public function getRoles(): array
    {
        return [new Role(SomeRole::Manager->value, [SomePermission::DocumentRead->value])];
    }
}
