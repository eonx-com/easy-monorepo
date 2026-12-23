<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'monolog' => [
        'handlers' => [
            'main' => [
                'id' => 'app.test_handler',
                'type' => 'service',
            ],
        ],
    ],
]);
