<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\Tests\Fixture\App\Inheritance\Entity\Vehicle;

return App::config([
    'easy_doctrine' => [
        'deferred_dispatcher_entities' => [
            Vehicle::class,
        ],
    ],
]);
