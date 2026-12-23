<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLock\Bundle\Enum\ConfigServiceId;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyLock\Tests\Fixture\App\Processor\WithLockProcessor;
use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure()
        ->public();

    $services->set(HandlerMiddlewareStub::class);

    $services->set(WithLockProcessor::class);

    $services->alias('test.lock_factory', ConfigServiceId::LockFactory->value);

    $services->alias('test.locker', LockerInterface::class);
};
