<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use stdClass;

return static function (ContainerConfigurator $containerConfigurator): void {
    if ($containerConfigurator->env() === 'no_easy_doctrine_bundle') {
        return;
    }

    $containerConfigurator->extension('easy_doctrine', [
        'easy_error_handler' => false,
        'deferred_dispatcher_entities' => [
            stdClass::class,
        ],
    ]);
};
