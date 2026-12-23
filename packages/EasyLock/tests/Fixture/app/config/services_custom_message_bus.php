<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;
use Symfony\Component\Messenger\MessageBus;

/**
 * @see \EonX\EasyLock\Tests\Unit\Bundle\EasyLockBundleTest::testMessageIsHandledWithoutLockByCustomMessageBus
 */
return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set('test.custom_message_bus', MessageBus::class)
        ->args([[service(HandlerMiddlewareStub::class)]])
        ->tag('messenger.bus')
        ->public();
};
