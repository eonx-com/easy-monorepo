<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Bundle\CompilerPass;

use EonX\EasyBatch\Messenger\Stamp\BatchItemStamp;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * A batch item that is returned without being handled is failed by ProcessBatchItemMiddleware, so a batch item
 * must not be sent for a lock contention retry by eonx-com/easy-lock.
 */
final class ExcludeBatchItemsFromLockContentionRetryCompilerPass implements CompilerPassInterface
{
    private const EXCLUDED_STAMPS_ARGUMENT = '$lockContentionRetryExcludedStamps';

    public function process(ContainerBuilder $container): void
    {
        if ($container->hasDefinition(ProcessWithLockMiddleware::class) === false) {
            return;
        }

        $middlewareDef = $container->getDefinition(ProcessWithLockMiddleware::class);
        /** @var string[] $excludedStamps */
        $excludedStamps = $middlewareDef->getArguments()[self::EXCLUDED_STAMPS_ARGUMENT] ?? [];
        $excludedStamps[] = BatchItemStamp::class;

        $middlewareDef->setArgument(self::EXCLUDED_STAMPS_ARGUMENT, \array_values(\array_unique($excludedStamps)));
    }
}
