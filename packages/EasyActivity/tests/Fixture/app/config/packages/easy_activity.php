<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    if ($containerConfigurator->env() === 'default_config') {
        return;
    }

    $containerConfigurator->extension('easy_activity', [
        'table_name' => 'activity_logs',
    ]);
};
