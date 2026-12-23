<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Tests\Stub\Configurator\HandlerLoggerConfiguratorStub;
use Monolog\Handler\NullHandler;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set('some-logger-configurator', HandlerLoggerConfiguratorStub::class)
        ->args([inline_service(NullHandler::class)]);
};
