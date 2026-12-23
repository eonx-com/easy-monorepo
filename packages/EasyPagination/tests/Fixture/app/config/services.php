<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyPagination\Pagination\StatelessPagination;
use EonX\EasyPagination\Tests\Fixture\App\Controller\PaginationController;
use EonX\EasyPagination\Tests\Fixture\App\Listener\PageFromPaginationListener;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();
    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(PaginationController::class)
        ->tag('controller.service_arguments');

    $services->set(PageFromPaginationListener::class);

    $services->set(StatelessPagination::class);
};
