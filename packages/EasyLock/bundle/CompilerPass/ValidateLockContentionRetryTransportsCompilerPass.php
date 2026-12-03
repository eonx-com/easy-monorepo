<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle\CompilerPass;

use EonX\EasyLock\Bundle\Enum\ConfigParam;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

final class ValidateLockContentionRetryTransportsCompilerPass implements CompilerPassInterface
{
    private const MESSENGER_RECEIVER_LOCATOR_ID = 'messenger.receiver_locator';

    public function process(ContainerBuilder $container): void
    {
        $transportsParam = ConfigParam::MessengerMiddlewareLockContentionRetryTransports->value;

        if ($container->hasParameter($transportsParam) === false
            || $container->hasDefinition(self::MESSENGER_RECEIVER_LOCATOR_ID) === false) {
            return;
        }

        /** @var string[] $transports */
        $transports = $container->getParameter($transportsParam);
        // The receiver locator of Symfony Messenger has the transports by name and by service id
        $knownTransports = \array_map('strval', \array_keys(
            (array)$container->getDefinition(self::MESSENGER_RECEIVER_LOCATOR_ID)
                ->getArgument(0)
        ));
        $unknownTransports = \array_diff($transports, $knownTransports);

        if (\count($unknownTransports) > 0) {
            throw new InvalidArgumentException(\sprintf(
                'Unknown transports "%s" in "easy_lock.messenger.middleware.lock_contention_retry.transports".'
                . ' Known transports are "%s".',
                \implode('", "', $unknownTransports),
                \implode('", "', $knownTransports)
            ));
        }
    }
}
