<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyBatch\Bundle\CompilerPass\ExcludeBatchItemsFromLockContentionRetryCompilerPass;
use EonX\EasyBatch\Messenger\Stamp\BatchItemStamp;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use stdClass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ExcludeBatchItemsFromLockContentionRetryCompilerPassTest extends AbstractUnitTestCase
{
    public function testItAddsBatchItemStampToExcludedStamps(): void
    {
        $container = new ContainerBuilder();
        $container->register(ProcessWithLockMiddleware::class)
            ->setArgument('$lockContentionRetryExcludedStamps', [stdClass::class]);

        (new ExcludeBatchItemsFromLockContentionRetryCompilerPass())->process($container);

        self::assertSame(
            [stdClass::class, BatchItemStamp::class],
            $container->getDefinition(ProcessWithLockMiddleware::class)
                ->getArgument('$lockContentionRetryExcludedStamps')
        );
    }

    public function testItDoesNothingWhenLockMiddlewareIsNotRegistered(): void
    {
        $container = new ContainerBuilder();

        (new ExcludeBatchItemsFromLockContentionRetryCompilerPass())->process($container);

        self::assertFalse($container->hasDefinition(ProcessWithLockMiddleware::class));
    }
}
