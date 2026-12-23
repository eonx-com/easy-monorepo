<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyHttpClient\Bundle\Enum\ConfigServiceId;
use EonX\EasyHttpClient\Tests\Fixture\App\Client\SomeClient;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(SomeClient::class)
        ->arg('$httpClient', service(ConfigServiceId::HttpClient->value))
        ->public();

    $services->alias('test.messenger.transport.sqs.factory', 'messenger.transport.sqs.factory')
        ->public();
};
