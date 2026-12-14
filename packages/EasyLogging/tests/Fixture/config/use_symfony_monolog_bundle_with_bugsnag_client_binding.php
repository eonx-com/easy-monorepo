<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Bugsnag\Client;
use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;
use EonX\EasyLogging\Tests\Stub\Factory\BugsnagClientFactoryStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->set('app.bugsnag_client', Client::class)
        ->factory(BugsnagClientFactoryStub::class . '::createWithoutShutdown');

    $services->defaults()
        ->autowire()
        ->bind('$bugsnagClient', service('app.bugsnag_client'));
    $services->set(BugsnagMonologHandler::class);
};
