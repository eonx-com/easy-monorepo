<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'easy_schedule' => [
        'clear_entity_manager_on_command_execution' => 'yes',
    ],
]);
