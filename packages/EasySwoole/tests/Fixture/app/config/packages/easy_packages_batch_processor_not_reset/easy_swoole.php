<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_swoole' => [
        'easy_batch' => [
            'reset_batch_processor' => false,
        ],
    ],
]);
