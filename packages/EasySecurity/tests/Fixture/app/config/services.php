<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use EonX\EasySecurity\Tests\Fixture\App\Controller\SubRequestController;
use EonX\EasySecurity\Tests\Fixture\App\Controller\UserController;
use EonX\EasySecurity\Tests\Fixture\App\Controller\VoterController;
use EonX\EasySecurity\Tests\Fixture\App\Provider\AnotherPermissionsProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\AnotherRolesProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\SomeDecoderProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\SomePermissionsProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\SomeRolesProvider;
use Monolog\Handler\TestHandler;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(AnotherPermissionsProvider::class);

    $services->set(AnotherRolesProvider::class);

    $services->set(ApiKeySecurityContextConfigurator::class);

    $services->set(SomeDecoderProvider::class);

    $services->set(SomePermissionsProvider::class);

    $services->set(SomeRolesProvider::class);

    $services->set(SubRequestController::class)
        ->tag('controller.service_arguments');

    $services->set(TestHandler::class);

    $services->set(UserController::class)
        ->tag('controller.service_arguments');

    $services->set(VoterController::class)
        ->tag('controller.service_arguments');
};
