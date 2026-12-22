<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_utils' => [
        'math' => [
            'format_decimal_separator' => ',',
            'format_thousands_separator' => ' ',
            'round_mode' => \PHP_ROUND_HALF_UP,
            'round_precision' => 2,
            'scale' => 3,
        ],
    ],
]);
