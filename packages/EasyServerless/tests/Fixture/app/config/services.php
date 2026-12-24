<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Bugsnag\Client;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyServerless\AppMetric\Client\AppMetricClientInterface;
use EonX\EasyServerless\Aws\Console\Formatter\MonologJsonOutputMessageFormatter;
use EonX\EasyServerless\Aws\Console\Formatter\OutputMessageFormatterInterface;
use EonX\EasyServerless\Bundle\Enum\ConfigServiceId;
use EonX\EasyServerless\Messenger\SqsHandler\SqsHandler;
use EonX\EasyServerless\Tests\Stub\ErrorHandler\ErrorHandler\ErrorHandlerStub;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Symfony\Component\Asset\PathPackage;
use Symfony\Component\Asset\UrlPackage;
use Symfony\Component\Asset\VersionStrategy\StaticVersionStrategy;
use Symfony\Component\Messenger\Transport\Serialization\Serializer;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->load('EonX\\EasyServerless\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude(['../src/Kernel', '../src/Message'])
        ->public();

    $services->set(ErrorHandlerInterface::class, ErrorHandlerStub::class)
        ->public();

    $services->set(OutputMessageFormatterInterface::class, MonologJsonOutputMessageFormatter::class);

    $services->set(TestHandler::class)
        ->public();
    $services->set('logger', Logger::class)
        ->args(['app', [service(TestHandler::class)]]);

    $services->set(SerializerInterface::class, Serializer::class)
        ->factory([Serializer::class, 'create']);

    $services->alias(ConfigServiceId::AppMetricLogger->value, 'logger');
    $services->alias('app.app_metric_client', AppMetricClientInterface::class)
        ->public();

    $services->set('app.custom_transport_sqs_handler', SqsHandler::class)
        ->arg('$partialBatchFailure', true)
        ->arg('$timeoutThresholdMilliseconds', 60000)
        ->arg('$transportName', 'custom')
        ->public();
    $services->set('app.partial_batch_failure_sqs_handler', SqsHandler::class)
        ->arg('$partialBatchFailure', true)
        ->public();

    $services->set('app.path_package', PathPackage::class)
        ->args(['/static', inline_service(StaticVersionStrategy::class)->args(['some-version', '%%s'])])
        ->tag('assets.package', [
            'package' => 'path',
        ]);
    $services->set('app.url_package', UrlPackage::class)
        ->args(['https://other.example.com', service('assets.empty_version_strategy')])
        ->tag('assets.package', [
            'package' => 'url',
        ]);
    $services->alias('app.bugsnag_client', Client::class)
        ->public();
    $services->set('app.another_path_package', PathPackage::class)
        ->args(['/another', inline_service(StaticVersionStrategy::class)->args(['another-version', '%%s'])])
        ->tag('assets.package', [
            'package' => 'another_path',
        ]);
    $services->alias('app.asset_packages', 'assets.packages')
        ->public();
};
