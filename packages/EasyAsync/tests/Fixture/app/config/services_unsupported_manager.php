<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Tests\Stub\Decorator\ObjectManagerDecoratorStub;
use EonX\EasyAsync\Tests\Stub\Registry\ManagerRegistryStub;

/**
 * @see \EonX\EasyAsync\Tests\Unit\Doctrine\Checker\ManagersSanityCheckerTest::testCheckSanityLogsWarningForUnsupportedManager
 * @see \EonX\EasyAsync\Tests\Unit\Doctrine\Closer\ConnectionCloserTest::testCloseLogsWarningForUnsupportedManager
 */
return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services
        ->set(ManagerRegistryStub::class)
        ->arg('$managers', [
            'some-manager' => inline_service(ObjectManagerDecoratorStub::class)
                ->args([service('doctrine.orm.default_entity_manager')]),
        ]);

    $services->alias(ManagerRegistry::class, ManagerRegistryStub::class);
};
