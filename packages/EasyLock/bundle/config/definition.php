<?php
declare(strict_types=1);

use Psr\Log\LogLevel;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->stringNode('connection')->defaultValue('doctrine.dbal.default_connection')->end()
            ->booleanNode('refresh_locks_on_keepalive')
                ->info(
                    'Refresh the locks acquired by Locker on the alarm signal of "messenger:consume --keepalive"'
                )
                ->defaultFalse()
            ->end()
            ->arrayNode('messenger')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('middleware')
                        ->canBeDisabled()
                        ->children()
                            // @todo in 7.0 use enumFqcn() with a LogLevel enum (requires symfony/config ^7.3)
                            ->enumNode('lock_not_acquired_log_level')
                                ->info('Log level used when a message is not handled because its lock is not acquired')
                                ->values([
                                    LogLevel::DEBUG,
                                    LogLevel::INFO,
                                    LogLevel::NOTICE,
                                    LogLevel::WARNING,
                                    LogLevel::ERROR,
                                    LogLevel::CRITICAL,
                                    LogLevel::ALERT,
                                    LogLevel::EMERGENCY,
                                ])
                                ->defaultValue(LogLevel::WARNING)
                            ->end()
                            ->arrayNode('lock_contention_retry')
                                ->info(
                                    'Retry a message that does not acquire a lock (retry: true) with its own retry'
                                    . ' limit and delays, separate from the retry strategy of the transport'
                                )
                                ->canBeEnabled()
                                ->children()
                                    ->integerNode('max_retries')->min(0)->defaultValue(13)->end()
                                    ->integerNode('delay')
                                        ->info('Delay before the first retry, in milliseconds')
                                        ->min(0)
                                        ->defaultValue(5000)
                                    ->end()
                                    ->floatNode('multiplier')->min(1)->defaultValue(2)->end()
                                    ->integerNode('max_delay')
                                        ->info('Maximum delay, in milliseconds. Use 0 for no maximum')
                                        ->min(0)
                                        ->defaultValue(600000)
                                    ->end()
                                    ->floatNode('jitter')->min(0)->max(1)->defaultValue(0.1)->end()
                                    ->arrayNode('transports')
                                        ->info('Names of the transports to retry for. Empty for all the transports')
                                        ->scalarPrototype()->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ->end();
};
