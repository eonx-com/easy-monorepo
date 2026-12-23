<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'framework' => [
        'profiler' => true,
        'test' => true,
        'validation' => true,
    ],
]);
