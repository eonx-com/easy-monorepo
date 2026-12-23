<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\Messenger\Factory\InMemoryPersistentTransportFactory;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Dispatcher\AsyncDispatcherInterface;
use EonX\EasyWebhook\Common\Factory\HttpClientFactoryInterface;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(Connection::class)
        ->factory([DriverManager::class, 'getConnection'])
        ->args([[
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]])
        ->public();

    $services->set('logger', NullLogger::class);

    $services->set(InMemoryPersistentTransportFactory::class);

    $services->set(ConfigServiceId::HttpClient->value, MockHttpClient::class)
        ->arg('$responseFactory', inline_service(TestResponseFactory::class));

    $services->alias('test.async_dispatcher', AsyncDispatcherInterface::class)
        ->public();

    $services->alias('test.http_client_factory', HttpClientFactoryInterface::class)
        ->public();

    $services->alias('test.webhook_client', WebhookClientInterface::class)
        ->public();
};
