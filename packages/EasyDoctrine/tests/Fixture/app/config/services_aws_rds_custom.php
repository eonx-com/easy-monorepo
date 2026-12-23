<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenProviderInterface;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->remove(AwsRdsAuthTokenProviderInterface::class);

    $services->set('some_log_handler', TestHandler::class)
        ->public();

    $services->set('some_iam_logger', Logger::class)
        ->arg('$name', 'some-iam-channel')
        ->arg('$handlers', [service('some_log_handler')]);

    $services->set('some_ssl_logger', Logger::class)
        ->arg('$name', 'some-ssl-channel')
        ->arg('$handlers', [service('some_log_handler')]);
};
