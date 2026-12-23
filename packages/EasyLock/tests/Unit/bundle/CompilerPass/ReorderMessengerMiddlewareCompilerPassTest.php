<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyAsync\Bundle\EasyAsyncBundle;
use EonX\EasyAsync\Bundle\Enum\ConfigParam as EasyAsyncConfigParam;
use EonX\EasyAsync\Messenger\Middleware\DoctrineManagersClearMiddleware;
use EonX\EasyLock\Bundle\CompilerPass\ReorderMessengerMiddlewareCompilerPass;
use EonX\EasyLock\Bundle\EasyLockBundle;
use EonX\EasyLock\Bundle\Enum\ConfigParam;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use EonX\EasyLock\Tests\Stub\CompilerPass\PrependMiddlewareCompilerPassStub;
use EonX\EasyLock\Tests\Stub\Middleware\HandlerMiddlewareStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Messenger\MessageBus;

final class ReorderMessengerMiddlewareCompilerPassTest extends AbstractUnitTestCase
{
    private const int EASY_BATCH_COMPILER_PASS_PRIORITY = -20;

    public function testProcessAddsMiddlewareToEachMessageBusAfterBusWithoutIterator(): void
    {
        $firstMiddleware = new IteratorArgument([new Reference('some-middleware')]);
        $secondMiddleware = new IteratorArgument([new Reference('other-middleware')]);
        $container = new ContainerBuilder();
        $container->setParameter(ConfigParam::MessengerMiddlewareEnabled->value, true);
        $container->register(ProcessWithLockMiddleware::class, ProcessWithLockMiddleware::class);
        $this->registerMessageBus($container, 'bus-without-iterator', []);
        $this->registerMessageBus($container, 'first-bus', $firstMiddleware);
        $this->registerMessageBus($container, 'second-bus', $secondMiddleware);

        new ReorderMessengerMiddlewareCompilerPass()
            ->process($container);

        self::assertEquals(
            [new Reference(ProcessWithLockMiddleware::class), new Reference('some-middleware')],
            $firstMiddleware->getValues()
        );
        self::assertEquals(
            [new Reference(ProcessWithLockMiddleware::class), new Reference('other-middleware')],
            $secondMiddleware->getValues()
        );
    }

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

    public function testProcessRunsBeforeEasyAsyncAndEasyBatchCompilerPasses(): void
    {
        $middleware = new IteratorArgument([]);
        $container = $this->createContainer($middleware);
        $container->setParameter(ConfigParam::MessengerMiddlewareEnabled->value, true);
        $container->setParameter(EasyAsyncConfigParam::MessengerWorkerMiddlewareEnabled->value, true);
        $container->register(ProcessWithLockMiddleware::class, ProcessWithLockMiddleware::class)
            ->setPublic(true);
        $container->register(DoctrineManagersClearMiddleware::class, DoctrineManagersClearMiddleware::class)
            ->setPublic(true);
        $container->register('easy-batch-middleware', HandlerMiddlewareStub::class)
            ->setPublic(true);
        $container->addCompilerPass(
            new PrependMiddlewareCompilerPassStub($middleware, 'easy-batch-middleware'),
            priority: self::EASY_BATCH_COMPILER_PASS_PRIORITY
        );
        new EasyAsyncBundle()
            ->build($container);
        new EasyLockBundle()
            ->build($container);

        $container->compile();

        self::assertEquals(
            [
                new Reference(DoctrineManagersClearMiddleware::class),
                new Reference('easy-batch-middleware'),
                new Reference(ProcessWithLockMiddleware::class),
            ],
            $middleware->getValues()
        );
    }

    private function createContainer(IteratorArgument $middleware): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $this->registerMessageBus($container, 'some-message-bus', $middleware);

        return $container;
    }

    private function registerMessageBus(
        ContainerBuilder $container,
        string $id,
        IteratorArgument|array $middleware,
    ): void {
        $container->register($id, MessageBus::class)
            ->setArguments([$middleware])
            ->addTag('messenger.bus')
            ->setPublic(true);
    }
}
