<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    // No min(1) on the page values: symfony/config before 7.4.9 and 8.0.9 checks an env placeholder as 0,
    // PaginationConfigProvider rejects values below 1 instead
    $definition->rootNode()
        ->children()
            ->arrayNode('pagination')
                ->info('Configures how the page number and page size are read from the request query.')
                ->addDefaultsIfNotSet()
                ->children()
                    ->stringNode('page_attribute')
                        ->info('Query parameter that holds the page number.')
                        ->defaultValue('page')
                    ->end()
                    ->integerNode('page_default')
                        ->info('Page number to use when the request has no valid page number. Must be 1 or more.')
                        ->defaultValue(1)
                    ->end()
                    ->stringNode('per_page_attribute')
                        ->info('Query parameter that holds the page size.')
                        ->defaultValue('perPage')
                    ->end()
                    ->integerNode('per_page_default')
                        ->info('Page size to use when the request has no valid page size. Must be 1 or more.')
                        ->defaultValue(15)
                    ->end()
                    ->integerNode('per_page_max')
                        ->defaultNull()
                        ->info('The largest page size a client can request, leave unset for no limit')
                    ->end()
                ->end()
            ->end()
            ->booleanNode('use_default_resolver')
                ->defaultTrue()
                ->info('When true, reads the page number and page size from the query of each request. '
                    . 'When false, page_default and per_page_default apply until you set a resolver.')
            ->end()
        ->end();
};
