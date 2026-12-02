<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Bundle\Enum\ConfigParam;
use EonX\EasyLock\Bundle\Enum\ConfigServiceId;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use Symfony\Component\Messenger\Retry\MultiplierRetryStrategy;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services
        ->set(ConfigServiceId::MessengerLockContentionRetryStrategy->value, MultiplierRetryStrategy::class)
        ->arg('$maxRetries', param(ConfigParam::MessengerMiddlewareLockContentionRetryMaxRetries->value))
        ->arg('$delayMilliseconds', param(ConfigParam::MessengerMiddlewareLockContentionRetryDelay->value))
        ->arg('$multiplier', param(ConfigParam::MessengerMiddlewareLockContentionRetryMultiplier->value))
        ->arg('$maxDelayMilliseconds', param(ConfigParam::MessengerMiddlewareLockContentionRetryMaxDelay->value))
        ->arg('$jitter', param(ConfigParam::MessengerMiddlewareLockContentionRetryJitter->value));

    $services
        ->get(ProcessWithLockMiddleware::class)
        // The receiver locator of Symfony Messenger has the transports by name and by service id
        ->arg('$senderLocator', service('messenger.receiver_locator'))
        ->arg(
            '$lockContentionRetryTransports',
            param(ConfigParam::MessengerMiddlewareLockContentionRetryTransports->value)
        )
        ->arg(
            '$lockContentionRetryStrategy',
            service(ConfigServiceId::MessengerLockContentionRetryStrategy->value)
        );
};
