<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Monolog\Handler\TestHandler;
use Monolog\Logger;

/**
 * @see \EonX\EasySecurity\Tests\Application\SymfonySecurity\Provider\PermissionExpressionFunctionProviderTest::testItLogsLocationWithoutPermission
 * @see \EonX\EasySecurity\Tests\Application\SymfonySecurity\Provider\RoleExpressionFunctionProviderTest::testItLogsLocationWithoutRole
 */
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set('logger', Logger::class)
        ->args(['app', [service(TestHandler::class)]]);
};
