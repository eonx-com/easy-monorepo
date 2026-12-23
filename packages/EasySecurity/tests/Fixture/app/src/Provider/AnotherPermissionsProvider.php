<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Provider;

use EonX\EasySecurity\Authorization\Provider\PermissionsProviderInterface;
use EonX\EasySecurity\Tests\Fixture\App\Enum\AnotherPermission;

final class AnotherPermissionsProvider implements PermissionsProviderInterface
{
    /**
     * @return string[]
     */
    public function getPermissions(): array
    {
        return [AnotherPermission::ReportWrite->value];
    }
}
