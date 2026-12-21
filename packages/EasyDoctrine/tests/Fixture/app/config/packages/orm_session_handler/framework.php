<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\SessionHandler\OrmSessionHandler;

return App::config([
    'framework' => [
        'session' => [
            'handler_id' => OrmSessionHandler::class,
            'storage_factory_id' => 'session.storage.factory.mock_file',
        ],
    ],
]);
