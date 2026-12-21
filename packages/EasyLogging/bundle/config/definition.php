<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('sensitive_data_sanitizer')
                ->canBeDisabled()
            ->end()
            ->arrayNode('bugsnag_handler')
                ->canBeEnabled()
                ->children()
                    ->integerNode('level')
                        ->defaultNull()
                        ->info('The log level to set on the Bugsnag handler, defaults to WARNING')
                    ->end()
                    ->arrayNode('channels')
                        ->info('Channels of the Bugsnag handler (the "app" channel if empty)')
                        ->stringPrototype()->end()
                        ->validate()
                            ->ifTrue(static fn(array $channels): bool => \count(\array_unique(\array_map(
                                static fn(string $channel): bool => \str_starts_with($channel, '!'),
                                $channels
                            ))) > 1)
                            ->thenInvalid('Cannot combine exclusive/inclusive definitions in channels list.')
                        ->end()
                    ->end()
                ->end()
            ->end()
        ->end();
};
