<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('http_headers')
                ->info('Configures the HTTP header names of the correlation id and the request id.')
                ->addDefaultsIfNotSet()
                ->children()
                    ->stringNode('correlation_id')
                        ->defaultValue('X-CORRELATION-ID')
                        ->info('Header used to resolve/send the correlation id from the HTTP request')
                    ->end()
                    ->stringNode('request_id')
                        ->defaultValue('X-REQUEST-ID')
                        ->info('Header used to resolve/send the request id from the HTTP request')
                    ->end()
                ->end()
            ->end()

            // Integrations
            ->arrayNode('easy_error_handler')
                ->info('Adds the ids as headers to error responses. Only when EasyErrorHandler is installed.')
                ->canBeDisabled('Set to false to not add the ids to error response headers.')
            ->end()
            ->arrayNode('easy_logging')
                ->info('Adds the ids to the extra data of log records. Only when EasyLogging is installed.')
                ->canBeDisabled('Set to false to not add the ids to log records.')
            ->end()
            ->arrayNode('easy_http_client')
                ->info('Adds the ids as headers to outgoing HTTP requests. Only when EasyHttpClient is installed.')
                ->canBeDisabled('Set to false to not add the ids to outgoing HTTP requests.')
            ->end()
            ->arrayNode('easy_webhook')
                ->info('Adds the ids as headers to webhook requests. Only when EasyWebhook is installed.')
                ->canBeDisabled('Set to false to not add the ids to webhook requests.')
            ->end()
        ->end();
};
