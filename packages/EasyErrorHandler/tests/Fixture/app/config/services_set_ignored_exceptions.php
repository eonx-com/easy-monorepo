<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyErrorHandler\Common\Provider\FromIterableErrorReporterProvider;
use EonX\EasyErrorHandler\Tests\Stub\Reporter\ErrorReporterStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(ErrorReporterStub::class);

    $services->set(FromIterableErrorReporterProvider::class)
        ->arg('$reporters', [service(ErrorReporterStub::class)]);
};
