<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyTest\Tests\Fixture\App\Function\SqliteContains;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'driver' => 'pdo_sqlite',
                    'server_version' => '3.40',
                    'url' => 'sqlite:///:memory:',
                ],
            ],
        ],
        'orm' => [
            'entity_managers' => [
                'default' => [
                    'dql' => [
                        'string_functions' => [
                            'CONTAINS' => SqliteContains::class,
                        ],
                    ],
                    'naming_strategy' => 'doctrine.orm.naming_strategy.underscore_number_aware',
                    'mappings' => [
                        'AppEntity' => [
                            'dir' => param('kernel.project_dir') . '/src/Entity',
                            'is_bundle' => false,
                            'prefix' => 'EonX\EasyTest\Tests\Fixture\App\Entity',
                            'type' => 'attribute',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
