<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Messenger\MessageBus;

/**
 * @see \EonX\EasyBatch\Tests\Application\Bundle\EasyBatchBundleTest
 */
return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set('some_bus_without_middleware', MessageBus::class)
        ->arg(0, [])
        ->tag('messenger.bus')
        ->public();
};
