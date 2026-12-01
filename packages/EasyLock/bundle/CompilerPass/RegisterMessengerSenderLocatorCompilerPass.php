<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle\CompilerPass;

use EonX\EasyLock\Bundle\Enum\ConfigParam;
use EonX\EasyLock\Messenger\Middleware\ProcessWithLockMiddleware;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Gives ProcessWithLockMiddleware the transports by name, so it can send a message for a lock contention retry.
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

        $senderReferences = [];

        foreach ($container->findTaggedServiceIds(self::MESSENGER_RECEIVER_TAG) as $transportId => $tags) {
            $senderReferences[$transportId] = new Reference($transportId);

            foreach ($tags as $tag) {
                if (isset($tag['alias'])) {
                    $senderReferences[$tag['alias']] = new Reference($transportId);
                }
            }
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
