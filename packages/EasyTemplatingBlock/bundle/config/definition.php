<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->booleanNode('is_debug')
                ->info('When true, each rendered block is wrapped in HTML comments with the event and block names.')
                ->defaultValue('%env(bool:APP_DEBUG)%')
            ->end()
            ->booleanNode('use_twig')
                ->info('When false, the Twig extension and the Twig block renderer are not registered.')
                ->defaultTrue()
            ->end()
        ->end();
};
