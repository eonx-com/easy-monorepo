<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId as EasyWebhookConfigServiceId;
use Symfony\Component\Messenger\EventListener\StopWorkerOnMessageLimitListener;
use Symfony\Contracts\HttpClient\HttpClientInterface;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autoconfigure()
        ->autowire();

    $services->load('EonX\\EasyRequestId\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Kernel',
            '../src/Message',
        ]);

    $services->set(LogCollectorProcessor::class);

    $services->set(StopWorkerOnMessageLimitListener::class)
        ->arg('$maximumNumberOfMessages', 1);

    $services->set(TestResponseFactory::class);

    $services->alias(EasyWebhookConfigServiceId::HttpClient->value, HttpClientInterface::class);
};
