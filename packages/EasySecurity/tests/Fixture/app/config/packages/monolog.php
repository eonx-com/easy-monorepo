<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Monolog\Handler\TestHandler;

return App::config([
    'monolog' => [
        'handlers' => [
            'test' => [
                'id' => TestHandler::class,
                'type' => 'service',
            ],
        ],
    ],
]);
