<?php
declare(strict_types=1);

use EonX\EasyPagination\Tests\Fixture\App\Controller\PaginationController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('pagination', '/pagination')
        ->controller(PaginationController::class);
};
