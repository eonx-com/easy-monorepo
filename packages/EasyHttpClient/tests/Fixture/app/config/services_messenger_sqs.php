<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyHttpClient\Tests\Stub\Logger\LoggerStub;
use Symfony\Component\Messenger\Transport\TransportInterface;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set('logger', LoggerStub::class)
        ->public();

    $services->set('test.messenger.transport.sqs', TransportInterface::class)
        ->factory([service('messenger.transport.sqs.factory'), 'createTransport'])
        ->args([
            'https://sqs.ap-southeast-2.amazonaws.com/123456789012/some-queue',
            [
                'access_key' => 'some-access-key',
                'auto_setup' => false,
                'debug' => true,
                'secret_key' => 'some-secret-key',
                'transport_name' => 'sqs',
            ],
            service('messenger.default_serializer'),
        ])
        ->public();
};
