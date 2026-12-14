<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Bugsnag\Client;
use EonX\EasyLogging\Tests\Stub\Factory\BugsnagClientFactoryStub;
use EonX\EasyLogging\Tests\Stub\Configurator\LoggerDependentClientConfiguratorStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    // Loaded on top of bugsnag_client.php: the client is built like EasyBugsnag builds it, by a static factory that
    // runs the tagged client configurators, and one of them needs a logger (like the EasyErrorHandler one does)
    $services = $containerConfigurator->services();

    $services->set(LoggerDependentClientConfiguratorStub::class)
        ->autowire()
        ->tag('easy_logging.tests.bugsnag_client_configurator');

    $services->set(Client::class)
        ->factory([BugsnagClientFactoryStub::class, 'create'])
        ->args([tagged_iterator('easy_logging.tests.bugsnag_client_configurator')]);
};
