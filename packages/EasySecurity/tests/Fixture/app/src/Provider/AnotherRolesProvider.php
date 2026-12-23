<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Provider;

use EonX\EasySecurity\Authorization\Provider\RolesProviderInterface;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherRole;

final class AnotherRolesProvider implements RolesProviderInterface
{
    /**
     * @return string[]
     */
    public function getRoles(): array
    {
        return [AnotherRole::Viewer->value];
    }
}
