<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->parameters()
        ->set('env(EASY_LOGGING_BUGSNAG_HANDLER_ENABLED_FALSE)', 'false')
        ->set('app.bugsnag_handler_enabled', '%env(bool:EASY_LOGGING_BUGSNAG_HANDLER_ENABLED_FALSE)%');

    $containerConfigurator->extension('easy_logging', [
        'bugsnag_handler' => [
            'enabled' => '%env(bool:EASY_LOGGING_BUGSNAG_HANDLER_ENABLED_FALSE)%',
        ],
    ]);
};
