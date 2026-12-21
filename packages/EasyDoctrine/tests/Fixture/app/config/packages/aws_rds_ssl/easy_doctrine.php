<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_doctrine' => [
        'aws_rds' => [
            'ssl' => [
                'ca_path' => __FILE__,
                'mode' => 'verify-ca',
            ],
        ],
    ],
]);
