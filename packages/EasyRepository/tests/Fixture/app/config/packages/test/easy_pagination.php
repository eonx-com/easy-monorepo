<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_pagination' => [
        'pagination' => [
            'page_default' => 1,
            'per_page_default' => 2,
        ],
    ],
]);
