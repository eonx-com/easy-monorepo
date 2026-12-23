<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyWebhook\Bundle\Enum\ConfigParam;
use EonX\EasyWebhook\Common\Strategy\MultiplierWebhookRetryStrategy;
use EonX\EasyWebhook\Common\Strategy\WebhookRetryStrategyInterface;

return static function (ContainerConfigurator $container): void {
    $container->parameters()
        ->set(ConfigParam::AsyncEnabled->value, false);

    $container->services()
        ->set(WebhookRetryStrategyInterface::class, MultiplierWebhookRetryStrategy::class)
        ->arg('$delayMilliseconds', 1);
};
