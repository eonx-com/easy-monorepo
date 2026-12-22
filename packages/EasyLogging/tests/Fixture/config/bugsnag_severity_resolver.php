<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Resolver\BugsnagSeverityResolverInterface;
use EonX\EasyLogging\Tests\Stub\Resolver\InfoBugsnagSeverityResolverStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set(BugsnagSeverityResolverInterface::class, InfoBugsnagSeverityResolverStub::class);
};
