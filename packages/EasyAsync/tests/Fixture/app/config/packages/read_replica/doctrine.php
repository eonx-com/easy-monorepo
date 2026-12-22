<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Doctrine\Checker\ManagersSanityCheckerTest::testCheckSanityReconnectsToReplica
 */
return App::config([
    'doctrine' => [
        'dbal' => [
            'connections' => [
                'default' => [
                    'keep_replica' => true,
                    'replicas' => [
                        'some_replica' => [
                            'url' => 'sqlite:///:memory:',
                        ],
                    ],
                ],
            ],
        ],
    ],
]);
