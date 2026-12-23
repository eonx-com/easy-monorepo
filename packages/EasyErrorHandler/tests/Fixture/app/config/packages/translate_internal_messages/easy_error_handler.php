<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_error_handler' => [
        'translate_internal_error_messages' => [
            'enabled' => true,
            'locale' => 'fr',
        ],
    ],
]);
