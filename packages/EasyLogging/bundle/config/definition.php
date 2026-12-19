<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('sensitive_data_sanitizer')
                ->info('Masks sensitive data in log records.')
                ->canBeDisabled('Set to false to log records without masking. When true, EasyUtilsBundle is required.')
            ->end()
            ->arrayNode('bugsnag_handler')
                ->info('Configures a Monolog handler that sends log records to Bugsnag.')
                ->canBeEnabled('Set to true to send log records to Bugsnag. Needs the Bugsnag client from EasyBugsnag.')
                ->children()
                    ->integerNode('level')
                        ->defaultNull()
                        ->info('The log level to set on the Bugsnag handler, defaults to WARNING')
                    ->end()
                    ->arrayNode('channels')
                        ->info('Channels of the Bugsnag handler (the "app" channel if empty)')
                        ->stringPrototype()->end()
                    ->end()
                ->end()
            ->end()
        ->end();
};
