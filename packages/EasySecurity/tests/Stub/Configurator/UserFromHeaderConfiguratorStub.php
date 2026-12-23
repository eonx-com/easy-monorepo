<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Stub\Configurator;

use EonX\EasySecurity\Common\Configurator\AbstractFromHeaderConfigurator;
use EonX\EasySecurity\Common\Context\SecurityContextInterface;
use EonX\EasySecurity\Tests\Stub\Entity\UserStub;
use Symfony\Component\HttpFoundation\Request;

final class UserFromHeaderConfiguratorStub extends AbstractFromHeaderConfigurator
{
    protected function doConfigure(SecurityContextInterface $context, Request $request, string $header): void
    {
        $context->setUser(new UserStub($header));
    }
}
