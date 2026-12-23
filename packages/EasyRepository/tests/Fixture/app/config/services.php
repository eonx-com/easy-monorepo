<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyRepository\Tests\Stub\Repository\DoctrineOrmItemRepositoryStub;
use EonX\EasyRepository\Tests\Stub\Repository\OptimizedDoctrineOrmItemRepositoryStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(DoctrineOrmItemRepositoryStub::class)
        ->public();

    $services->set(OptimizedDoctrineOrmItemRepositoryStub::class)
        ->public();
};
