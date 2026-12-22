<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyActivity\Messenger\Message\ActivityLogEntryMessage;

return App::config([
    'framework' => [
        'messenger' => [
            'transports' => [
                'async' => [
                    'dsn' => 'in-memory-persistent://',
                ],
            ],
            'routing' => [
                ActivityLogEntryMessage::class => 'async',
            ],
        ],
    ],
]);
