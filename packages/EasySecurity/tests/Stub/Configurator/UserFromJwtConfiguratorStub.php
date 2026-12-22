<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Stub\Configurator;

use EonX\EasyApiToken\Common\ValueObject\Jwt;
use EonX\EasySecurity\Common\Configurator\AbstractFromJwtConfigurator;
use EonX\EasySecurity\Common\Context\SecurityContextInterface;
use EonX\EasySecurity\Tests\Stub\Entity\UserStub;
use Symfony\Component\HttpFoundation\Request;

final class UserFromJwtConfiguratorStub extends AbstractFromJwtConfigurator
{
    protected function doConfigure(SecurityContextInterface $context, Request $request, Jwt $token): void
    {
        /** @var string $userIdentifier */
        $userIdentifier = $this->getClaim($token, 'sub', 'some-default-user');

        $context->setUser(new UserStub($userIdentifier));
    }
}
