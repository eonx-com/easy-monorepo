<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Bundle\CompilerPass;

use EonX\EasyLogging\Bundle\Enum\BundleParam;
use EonX\EasyLogging\Bundle\Enum\ConfigParam;
use EonX\EasyLogging\Bundle\Enum\ConfigServiceId;
use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ConfigureBugsnagMonologHandlerCompilerPass implements CompilerPassInterface
{
    private const string HANDLERS_TO_CHANNELS_PARAM = 'monolog.handlers_to_channels';

    private const string HANDLER_ID_PREFIX = 'monolog.handler.';

    private const string MAIN_CHANNEL = 'app';

    public function process(ContainerBuilder $container): void
    {
        $handlerId = self::HANDLER_ID_PREFIX . BundleParam::BugsnagHandlerName->value;

        /** @var array<string, array{type: string, elements: list<string>}|null> $handlersToChannels */
        $handlersToChannels = $container->getParameter(self::HANDLERS_TO_CHANNELS_PARAM);

        if (\array_key_exists($handlerId, $handlersToChannels) === false) {
            return;
        }

        $isEnabled = $container->hasParameter(ConfigParam::BugsnagHandlerEnabled->value)
            && (bool) $container->getParameter(ConfigParam::BugsnagHandlerEnabled->value);
        $bundleServiceId = ConfigServiceId::BugsnagMonologHandler->value;
        $isDeclaredByApplication = $this->isDeclaredByApplication($container, $handlerId, $bundleServiceId);
        $isOverriddenByApplication = $container->hasAlias($handlerId) === false
            || (string) $container->getAlias($handlerId) !== $bundleServiceId;

        if ($isOverriddenByApplication === false && $isEnabled === false) {
            $container->removeAlias($handlerId);
            unset($handlersToChannels[$handlerId]);
            $container->setParameter(self::HANDLERS_TO_CHANNELS_PARAM, $handlersToChannels);

            return;
        }

        if ($isOverriddenByApplication === false && $isDeclaredByApplication) {
            unset($handlersToChannels[$handlerId]);
            $container->setParameter(self::HANDLERS_TO_CHANNELS_PARAM, $handlersToChannels);

            return;
        }

        if ($isEnabled && $isDeclaredByApplication === false) {
            /** @var list<string> $channels */
            $channels = $container->getParameter(ConfigParam::BugsnagHandlerChannels->value);
            $handlersToChannels[$handlerId] = $this->mergeChannels(
                $this->buildChannels($channels),
                $handlersToChannels[$handlerId]
            );
            $container->setParameter(self::HANDLERS_TO_CHANNELS_PARAM, $handlersToChannels);
        }
    }

    /**
     * @param list<string> $channels
     *
     * @return array{type: string, elements: list<string>}
     */
    private function buildChannels(array $channels): array
    {
        if (\count($channels) === 0) {
            return ['elements' => [self::MAIN_CHANNEL], 'type' => 'inclusive'];
        }

        $isExclusive = \str_starts_with($channels[0], '!');
        $elements = \array_map(
            static fn(string $channel): string => $isExclusive ? \substr($channel, 1) : $channel,
            $channels
        );

        return [
            'elements' => \array_values(\array_unique($elements)),
            'type' => $isExclusive ? 'exclusive' : 'inclusive',
        ];
    }

    private function isDeclaredByApplication(
        ContainerBuilder $container,
        string $handlerId,
        string $bundleServiceId,
    ): bool {
        foreach ($container->getAliases() as $id => $alias) {
            $serviceId = (string) $alias;

            if (($id === $handlerId && $serviceId === $bundleServiceId)
                || \str_starts_with($id, self::HANDLER_ID_PREFIX) === false) {
                continue;
            }

            $class = $container->has($serviceId)
                ? $container->findDefinition($serviceId)
                    ->getClass() ?? $serviceId
                : $serviceId;

            if ($class === BugsnagMonologHandler::class) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{type: string, elements: list<string>} $channels
     * @param array{type: string, elements: list<string>}|null $applicationChannels
     *
     * @return array{type: string, elements: list<string>}
     */
    private function mergeChannels(array $channels, ?array $applicationChannels): array
    {
        if ($applicationChannels === null) {
            return $channels;
        }

        if ($applicationChannels['type'] !== $channels['type']) {
            throw new InvalidConfigurationException(\sprintf(
                'Cannot combine exclusive/inclusive definitions of "easy_logging.bugsnag_handler.channels" (["%s"] '
                . 'if empty) and "monolog.handlers.%s.channels".',
                self::MAIN_CHANNEL,
                BundleParam::BugsnagHandlerName->value
            ));
        }

        return [
            'elements' => \array_values(\array_unique([...$channels['elements'], ...$applicationChannels['elements']])),
            'type' => $channels['type'],
        ];
    }
}
