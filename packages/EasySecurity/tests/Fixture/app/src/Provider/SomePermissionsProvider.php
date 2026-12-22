<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Provider;

use EonX\EasySecurity\Authorization\Provider\PermissionsProviderInterface;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherPermission;

final class SomePermissionsProvider implements PermissionsProviderInterface
{
    /**
     * @return string[]
     */
    public function getPermissions(): array
    {
        return [AnotherPermission::ReportRead->value];
    }
}
