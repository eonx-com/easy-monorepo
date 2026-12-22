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
            'entity_managers' => [
                'default' => [
                    'mappings' => [
                        'AppEntity' => [
                            'dir' => param('kernel.project_dir') . '/../../Stub/Entity',
                            'is_bundle' => false,
                            'prefix' => 'EonX\EasyRepository\Tests\Stub\Entity',
                            'type' => 'attribute',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
