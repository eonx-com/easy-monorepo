<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_doctrine' => [
        'aws_rds' => [
            'iam' => true,
            'ssl' => [
                'ca_path' => __FILE__,
            ],
        ],
    ],
]);
