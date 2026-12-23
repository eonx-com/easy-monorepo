<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Aws\MockHandler;
use Aws\Result;
use Aws\Sqs\SqsClient;
use EonX\EasyNotification\Bundle\Enum\ConfigServiceId;
use EonX\EasyNotification\Client\NotificationClientInterface;
use EonX\EasyNotification\Factory\QueueTransportFactoryInterface;
use EonX\EasyNotification\Provider\ConfigProviderInterface;
use EonX\EasyNotification\Provider\SubscribeInfoProviderInterface;
use EonX\EasyNotification\Tests\Stub\Factory\SqsQueueTransportFactoryStub;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\Clock;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(TestResponseFactory::class);

    $services->set(ConfigServiceId::ConfigCache->value, ArrayAdapter::class)
        ->arg('$clock', inline_service(Clock::class));

    $services->set(MockHandler::class)
        ->args([[inline_service(Result::class)]])
        ->public();

    $services->set(SqsClient::class)
        ->args([[
            'credentials' => [
                'key' => 'some-key',
                'secret' => 'some-secret',
            ],
            'handler' => service(MockHandler::class),
            'region' => 'ap-southeast-2',
            'version' => 'latest',
        ]]);

    $services->set(QueueTransportFactoryInterface::class, SqsQueueTransportFactoryStub::class)
        ->arg('$sqsClient', service(SqsClient::class));

    $services->alias('test.config_provider', ConfigProviderInterface::class)
        ->public();

    $services->alias('test.notification_client', NotificationClientInterface::class)
        ->public();

    $services->alias('test.subscribe_info_provider', SubscribeInfoProviderInterface::class)
        ->public();
};
