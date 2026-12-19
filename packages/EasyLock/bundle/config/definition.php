<?php
declare(strict_types=1);

use Psr\Log\LogLevel;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->stringNode('connection')
                ->info('Service ID of the connection the lock store uses. '
                    . 'When the service does not exist, the locks use local files (flock).')
                ->defaultValue('doctrine.dbal.default_connection')
            ->end()
            ->arrayNode('messenger')
                ->info('Configures the Messenger integration.')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('middleware')
                        ->info('Configures the middleware that handles messages with a lock, '
                            . 'added at the start of each message bus.')
                        ->canBeDisabled('Set to false to not add the lock middleware to the message buses.')
                        ->children()
                            ->enumNode('lock_not_acquired_log_level')
                                ->info('Log level used when a message is not handled because its lock is not acquired')
                                ->values(\array_values(new ReflectionClass(LogLevel::class)->getConstants()))
                                ->defaultValue(LogLevel::WARNING)
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ->end();
};
