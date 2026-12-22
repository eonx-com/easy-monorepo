<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->stringNode('api_url')
                ->isRequired()
                ->cannotBeEmpty()
            ->end()
            ->integerNode('config_expires_after')
                ->defaultValue(3600)
            ->end()
        ->end();
};
