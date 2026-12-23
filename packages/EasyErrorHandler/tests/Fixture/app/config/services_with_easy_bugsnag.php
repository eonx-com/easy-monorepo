<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Tests\Stub\Ignorer\BugsnagExceptionIgnorerStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autoconfigure();

    $services->set(BugsnagExceptionIgnorerStub::class);
};
