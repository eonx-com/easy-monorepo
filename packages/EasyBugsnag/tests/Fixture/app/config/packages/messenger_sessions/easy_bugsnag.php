<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_bugsnag' => [
        'session_tracking' => [
            'messenger_message_count_for_sessions' => true,
        ],
    ],
]);
