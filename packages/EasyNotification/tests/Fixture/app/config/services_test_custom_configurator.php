<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyNotification\Tests\Fixture\App\Configurator\SomeHeaderQueueMessageConfigurator;

/**
 * @see \EonX\EasyNotification\Tests\Application\Bundle\EasyNotificationBundleTest::testCustomConfiguratorIsAppliedToMessage
 */
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(SomeHeaderQueueMessageConfigurator::class)
        ->autoconfigure();
};
