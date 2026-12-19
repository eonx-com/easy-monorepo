<?php
declare(strict_types=1);

use EonX\EasyApiPlatform\EasyErrorHandler\Builder\ApiPlatformErrorResponseBuilderInterface;
use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasyErrorHandler\Bundle\EasyErrorHandlerBundle;
use Symfony\Component\Config\Definition\Builder\NodeBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $rootNode = $definition->rootNode();
    $rootNode
        ->children()
            ->arrayNode('advanced_search_filter')
                ->info('Configures the advanced search filter.')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('iri_fields')
                        ->defaultValue([])
                        ->info('Fields that could be passed as IRI')
                        ->stringPrototype()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('custom_paginator')
                ->info('Configures the custom paginator for collection responses.')
                ->canBeDisabled('Set to false to use the API Platform paginator output for collections.')
            ->end()
            ->arrayNode('output_sanitizer')
                ->info('Configures the escape of HTML angle brackets in application/json responses.')
                ->canBeEnabled('Set to true to replace "<" and ">" with HTML entities in application/json responses.')
            ->end()
            ->arrayNode('reject_existing_resources_in_nested_input')
                ->info('Reject an "id" or an IRI that references an existing resource in nested input')
                ->canBeEnabled('Set to true to reject nested input that references an existing resource.')
                ->children()
                    ->arrayNode('ignored_resources')
                        ->defaultValue([])
                        ->info('API resources or interfaces that nested input can reference by "id", "@id" or IRI')
                        ->stringPrototype()
                        ->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('return_not_found_on_read_operations')
                ->info('Configures a not found error for read operations that return no data.')
                ->canBeDisabled('Set to false to not throw a not found error when a read operation finds no data.')
            ->end()
        ->end();

    if (\class_exists(EasyErrorHandlerBundle::class)) {
        $easyErrorHandlerDefinition = $rootNode->children()
            ->arrayNode('easy_error_handler')
                ->info('Configures API Platform error responses. Only when EasyErrorHandlerBundle is enabled.')
                ->canBeDisabled('Set to false to not use the API Platform error response builders.')
                ->children();

        $easyErrorHandlerDefinition->append(
            new NodeBuilder()
                ->arrayNode('custom_serializer_exceptions')
                    ->info('Custom serializer exceptions to be handled by '
                       . ApiPlatformErrorResponseBuilderInterface::class)
                    ->arrayPrototype()
                        ->children()
                            ->stringNode('class')
                                ->info('Exact class of the exception.')
                                ->isRequired()
                            ->end()
                            ->stringNode('message_pattern')
                                ->info('Regular expression that the exception message must match.')
                                ->isRequired()
                            ->end()
                            ->stringNode('violation_message')
                                ->info('Translation key of the violation message for the property path.')
                                ->isRequired()
                            ->end()
                        ->end()
                    ->end()
        );

        $easyErrorHandlerDefinition->append(
            new NodeBuilder()
                ->variableNode('validation_error_code')
                ->info('Error code for validation error responses: integer, string or backed enum.')
                ->validate()
                    ->ifTrue(
                        static fn($value): bool => \is_int($value) === false
                            && \is_string($value) === false
                            && ($value instanceof BackedEnum) === false
                    )
                    ->thenInvalid('The validation_error_code must be an int, string, or BackedEnum.')
                ->end()
                ->defaultNull()
        );

        if (\class_exists(EasyBugsnagBundle::class)) {
            $easyErrorHandlerDefinition->append(
                new NodeBuilder()
                    ->booleanNode('report_exceptions_to_bugsnag')
                        ->info('Report exceptions handled by '
                        . ApiPlatformErrorResponseBuilderInterface::class . ' to Bugsnag')
                        ->defaultFalse()
            );
        }
    }
};
