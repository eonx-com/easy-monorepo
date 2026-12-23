<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Factory;

use EonX\EasySecurity\Authorization\Factory\AuthorizationMatrixFactoryInterface;
use EonX\EasySecurity\Authorization\Provider\AuthorizationMatrixProvider;
use EonX\EasySecurity\Authorization\Provider\AuthorizationMatrixProviderInterface;

final class CustomAuthorizationMatrixFactory implements AuthorizationMatrixFactoryInterface
{
    public function create(): AuthorizationMatrixProviderInterface
    {
        return new AuthorizationMatrixProvider(['some-custom-role'], ['some-custom-permission']);
    }
}
