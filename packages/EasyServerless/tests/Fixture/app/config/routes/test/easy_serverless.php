<?php
declare(strict_types=1);

use EonX\EasyServerless\Bundle\Enum\BundleParam;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->import('.', BundleParam::RouteType->value);
};
