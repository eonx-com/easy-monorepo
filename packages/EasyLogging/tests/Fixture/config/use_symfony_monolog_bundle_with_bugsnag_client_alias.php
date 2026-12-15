<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Bugsnag\Client;
use EonX\EasyLogging\Tests\Stub\Factory\BugsnagClientFactoryStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->set('app.bugsnag_client', Client::class)
        ->factory(BugsnagClientFactoryStub::class . '::createWithoutShutdown');

    $services->alias(Client::class . ' $bugsnagClient', 'app.bugsnag_client');
};
