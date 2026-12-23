<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Doctrine\Checker\ManagersSanityCheckerTest
 * @see \EonX\EasyAsync\Tests\Unit\Doctrine\Clearer\ManagersClearerTest
 * @see \EonX\EasyAsync\Tests\Unit\Doctrine\Closer\ConnectionCloserTest
 * @see \EonX\EasyAsync\Tests\Unit\Messenger\Listener\ClosePersistentConnectionListenerTest
 * @see \EonX\EasyAsync\Tests\Unit\Messenger\Middleware\DoctrineManagersClearMiddlewareTest
 * @see \EonX\EasyAsync\Tests\Unit\Messenger\Middleware\DoctrineManagersSanityCheckMiddlewareTest
 * @see \EonX\EasyAsync\Tests\Unit\Messenger\Subscriber\ClosePersistentConnectionServerlessSubscriberTest
 * @see \EonX\EasyAsync\Tests\Unit\Laravel\Listeners\DoctrineManagersClearListenerTest
 * @see \EonX\EasyAsync\Tests\Unit\Laravel\Listeners\DoctrineManagersSanityCheckListenerTest
 */
return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'other' => [
                    'driver' => 'pdo_sqlite',
                    'url' => 'sqlite:///:memory:',
                ],
            ],
            'default_connection' => 'default',
        ],
        'orm' => [
            'default_entity_manager' => 'default',
            'entity_managers' => [
                'other' => [
                    'connection' => 'other',
                    'mappings' => [
                        'App' => [
                            'dir' => '%kernel.project_dir%/src/Entity',
                            'is_bundle' => false,
                            'prefix' => 'EonX\EasyAsync\Tests\Fixture\App\Entity',
                            'type' => 'attribute',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
