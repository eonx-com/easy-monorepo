<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\SessionHandler\OrmSessionHandler;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(OrmSessionHandler::class)
        ->arg('$managerRegistry', service('doctrine'))
        ->arg('$options', [
            'db_data_col' => 'app_session_data',
            'db_id_col' => 'app_session_id',
            'db_lifetime_col' => 'app_session_lifetime',
            'db_table' => 'app_sessions',
            'db_time_col' => 'app_session_time',
        ]);
};
