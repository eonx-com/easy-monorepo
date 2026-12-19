<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->stringNode('api_url')
                ->info('Base URL of the notification API. Required: the config and subscribe info providers use it.')
            ->end()
            ->integerNode('config_expires_after')
                ->info('Number of seconds that the config from the notification API stays in the in-memory cache.')
                ->defaultValue(3600)
            ->end()
        ->end();
};
