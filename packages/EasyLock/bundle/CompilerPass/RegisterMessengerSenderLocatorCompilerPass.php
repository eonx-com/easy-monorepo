<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle\CompilerPass;

use EonX\EasyLock\Bundle\Enum\ConfigParam;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Gives ProcessWithLockMiddleware the transports by name, so it can send a message for a lock contention retry.
 * When the configuration has a list of transports, only these transports are given.
 */
final class RegisterMessengerSenderLocatorCompilerPass implements CompilerPassInterface
{
    private const MESSENGER_RECEIVER_TAG = 'messenger.receiver';

    public function process(ContainerBuilder $container): void
    {
        if ($this->isEnabled($container) === false) {
            return;
        }

        if ($container->hasDefinition(ProcessWithLockMiddleware::class) === false) {
            return;
        }

        /** @var string[] $transports */
        $transports = $container->getParameter(ConfigParam::LockContentionRetryTransports->value);
        $senderReferences = [];

        foreach ($container->findTaggedServiceIds(self::MESSENGER_RECEIVER_TAG) as $transportId => $tags) {
            $names = [$transportId];

            foreach ($tags as $tag) {
                if (isset($tag['alias'])) {
                    $names[] = $tag['alias'];
                }
            }

            // A transport that is not in the locator is not retried for lock contention
            if (\count($transports) > 0 && \count(\array_intersect($names, $transports)) === 0) {
                continue;
            }

            foreach ($names as $name) {
                $senderReferences[$name] = new Reference($transportId);
            }
        }

        $unknownTransports = \array_diff($transports, \array_keys($senderReferences));

        if (\count($unknownTransports) > 0) {
            throw new LogicException(\sprintf(
                'The transports "%s" of the lock contention retry do not exist.',
                \implode('", "', $unknownTransports)
            ));
        }

        $container
            ->getDefinition(ProcessWithLockMiddleware::class)
            ->setArgument('$senderLocator', ServiceLocatorTagPass::register($container, $senderReferences));
    }

    private function isEnabled(ContainerBuilder $container): bool
    {
        $param = ConfigParam::LockContentionRetryEnabled->value;

        return $container->hasParameter($param) && $container->getParameter($param) === true;
    }
}
