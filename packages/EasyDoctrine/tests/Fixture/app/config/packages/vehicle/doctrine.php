<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return App::config([
    'doctrine' => [
        'orm' => [
            'entity_managers' => [
                'default' => [
                    'mappings' => [
                        'AppInheritanceEntity' => [
                            'dir' => param('kernel.project_dir') . '/src/Inheritance/Entity',
                            'is_bundle' => false,
                            'prefix' => 'EonX\EasyDoctrine\Tests\Fixture\App\Inheritance\Entity',
                            'type' => 'attribute',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
