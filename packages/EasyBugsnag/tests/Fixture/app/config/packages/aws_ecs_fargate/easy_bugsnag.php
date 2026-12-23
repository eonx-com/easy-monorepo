<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_bugsnag' => [
        'aws_ecs_fargate' => [
            'meta_url' => 'file://' . \dirname(__DIR__, 4) . '/fargate/task',
        ],
    ],
]);
