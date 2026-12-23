<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Stub\Configurator;

use EonX\EasyApiToken\Common\ValueObject\Jwt;
use EonX\EasySecurity\Common\Configurator\AbstractFromJwtConfigurator;
use EonX\EasySecurity\Common\Context\SecurityContextInterface;
use Symfony\Component\HttpFoundation\Request;

final class PermissionsFromJwtConfiguratorStub extends AbstractFromJwtConfigurator
{
    protected function doConfigure(SecurityContextInterface $context, Request $request, Jwt $token): void
    {
        $context->addPermissions($this->getMainClaim($token, ['some-default-permission']));
    }
}
