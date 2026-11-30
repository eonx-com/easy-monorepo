<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    // No min(1) on the page values: symfony/config before 7.4.9 and 8.0.9 checks an env placeholder as 0,
    // PaginationConfigProvider rejects values below 1 instead
    $definition->rootNode()
        ->children()
            ->arrayNode('pagination')
                ->addDefaultsIfNotSet()
                ->children()
                    ->stringNode('page_attribute')->defaultValue('page')->end()
                    ->integerNode('page_default')->defaultValue(1)->end()
                    ->stringNode('per_page_attribute')->defaultValue('perPage')->end()
                    ->integerNode('per_page_default')->defaultValue(15)->end()
                    ->integerNode('per_page_max')
                        ->defaultNull()
                        ->info('The largest page size a client can request, leave unset for no limit')
                    ->end()
                ->end()
            ->end()
            ->booleanNode('use_default_resolver')
                ->defaultTrue()
                ->info('Resolve pagination from request by default')
            ->end()
        ->end();
};
