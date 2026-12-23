<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyWebhook\Messenger\Message\SendWebhookMessage;

return App::config([
    'framework' => [
        'messenger' => [
            'routing' => [
                SendWebhookMessage::class => 'async',
            ],
            'transports' => [
                'async' => [
                    'dsn' => 'in-memory-persistent://',
                ],
            ],
        ],
        'test' => true,
        'validation' => true,
    ],
]);
