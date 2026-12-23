<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'driver' => 'pdo_sqlite',
                    'url' => 'sqlite:///:memory:',
                ],
            ],
        ],
        'orm' => [
            'default_entity_manager' => 'default',
            'entity_managers' => [
                'default' => [
                    'connection' => 'default',
                    'mappings' => [
                        'AppEntity' => [
                            'dir' => param('kernel.project_dir') . '/src/Entity',
                            'is_bundle' => false,
                            'prefix' => 'EonX\EasySchedule\Tests\Fixture\App\Entity',
                            'type' => 'attribute',
                        ],
                    ],
                ],
                'secondary' => [
                    'connection' => 'default',
                    'mappings' => [
                        'AppEntity' => [
                            'dir' => param('kernel.project_dir') . '/src/Entity',
                            'is_bundle' => false,
                            'prefix' => 'EonX\EasySchedule\Tests\Fixture\App\Entity',
                            'type' => 'attribute',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
