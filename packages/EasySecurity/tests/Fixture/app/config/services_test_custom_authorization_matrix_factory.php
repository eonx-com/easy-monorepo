<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasySecurity\Authorization\Factory\AuthorizationMatrixFactoryInterface;
use EonX\EasySecurity\Tests\Fixture\App\Factory\CustomAuthorizationMatrixFactory;

/**
 * @see \EonX\EasySecurity\Tests\Application\Common\DataCollector\SecurityContextDataCollectorTest::testItCollectsNoProvidersOfCustomAuthorizationMatrixFactory
 */
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(AuthorizationMatrixFactoryInterface::class, CustomAuthorizationMatrixFactory::class);
};
