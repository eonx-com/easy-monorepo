<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_pagination' => [
        'pagination' => [
            'page_attribute' => 'some-page',
            'page_default' => 3,
            'per_page_attribute' => 'some-per-page',
            'per_page_default' => 25,
        ],
        'use_default_resolver' => false,
    ],
]);
