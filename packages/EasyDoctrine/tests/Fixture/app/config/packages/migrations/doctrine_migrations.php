<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\Tests\Fixture\App\Migration\AwareMigration;
use EonX\EasyDoctrine\Tests\Fixture\App\Migration\SimpleMigration;

return App::config([
    'doctrine_migrations' => [
        'migrations' => [
            AwareMigration::class,
            SimpleMigration::class,
        ],
    ],
]);
