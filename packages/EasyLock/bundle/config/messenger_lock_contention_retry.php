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
        ->arg('$maxRetries', param(ConfigParam::LockContentionRetryMaxRetries->value))
        ->arg('$delayMilliseconds', param(ConfigParam::LockContentionRetryDelay->value))
        ->arg('$multiplier', param(ConfigParam::LockContentionRetryMultiplier->value))
        ->arg('$maxDelayMilliseconds', param(ConfigParam::LockContentionRetryMaxDelay->value))
        ->arg('$jitter', param(ConfigParam::LockContentionRetryJitter->value));

    $services
        ->get(ProcessWithLockMiddleware::class)
        // The receiver locator of Symfony Messenger has the transports by name and by service id
        ->arg('$senderLocator', service('messenger.receiver_locator'))
        ->arg('$lockContentionRetryTransports', param(ConfigParam::LockContentionRetryTransports->value))
        ->arg(
            '$lockContentionRetryStrategy',
            service(ConfigServiceId::MessengerLockContentionRetryStrategy->value)
        );
};
