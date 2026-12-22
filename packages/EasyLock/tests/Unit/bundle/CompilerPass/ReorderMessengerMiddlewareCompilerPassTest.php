<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyLock\Bundle\CompilerPass\ReorderMessengerMiddlewareCompilerPass;
use EonX\EasyLock\Bundle\Enum\ConfigParam;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Messenger\MessageBus;

final class ReorderMessengerMiddlewareCompilerPassTest extends AbstractUnitTestCase
{
    public function testProcessDoesNotChangeMessageBusWhenEnabledParameterIsNotSet(): void
    {
        $middleware = new IteratorArgument([new Reference('some-middleware')]);
        $container = $this->createContainer($middleware);
        $container->register(ProcessWithLockMiddleware::class, ProcessWithLockMiddleware::class);

        new ReorderMessengerMiddlewareCompilerPass()
            ->process($container);

        self::assertEquals([new Reference('some-middleware')], $middleware->getValues());
    }

    public function testProcessDoesNotChangeMessageBusWhenMiddlewareIsNotRegistered(): void
    {
        $middleware = new IteratorArgument([new Reference('some-middleware')]);
        $container = $this->createContainer($middleware);
        $container->setParameter(ConfigParam::MessengerMiddlewareEnabled->value, true);

        new ReorderMessengerMiddlewareCompilerPass()
            ->process($container);

        self::assertEquals([new Reference('some-middleware')], $middleware->getValues());
    }

    private function createContainer(IteratorArgument $middleware): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register('some-message-bus', MessageBus::class)
            ->setArguments([$middleware])
            ->addTag('messenger.bus');

        return $container;
    }
}
