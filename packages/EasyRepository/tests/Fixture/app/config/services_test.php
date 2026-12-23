<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyRepository\Tests\Stub\Repository\OptimizedDoctrineOrmProductRepositoryStub;
use EonX\EasyRepository\Tests\Stub\Repository\PaginatedDoctrineOrmItemRepositoryStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(PaginatedDoctrineOrmItemRepositoryStub::class)
        ->public();

    $services->set(OptimizedDoctrineOrmProductRepositoryStub::class)
        ->public();
};
