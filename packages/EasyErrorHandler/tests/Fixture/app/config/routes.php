<?php
declare(strict_types=1);

namespace Symfony\Component\Routing\Loader\Configurator;

use EonX\EasyErrorHandler\Tests\Fixture\App\Controller\FailureController;

return static function (RoutingConfigurator $routes): void {
    $routes->add('failure', '/failures/{name}.{_format}')
        ->controller(FailureController::class)
        ->defaults(['_format' => null])
        ->requirements(['_format' => 'xml']);
};
