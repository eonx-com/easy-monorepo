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
                ->info('Uses the custom paginator output for collections. When false, the API Platform output is used.')
                ->canBeDisabled()
            ->end()
            ->arrayNode('output_sanitizer')
                ->info('Replaces "<" and ">" with HTML entities in application/json responses.')
                ->canBeEnabled()
            ->end()
            ->arrayNode('reject_existing_resources_in_nested_input')
                ->info('Rejects an "id" or an IRI in nested input that references an existing resource. '
                    . 'Allows a plain IRI for a non-writable link, and an "id" or "@id" that matches the existing '
                    . 'nested object that API Platform populates.')
                ->canBeEnabled()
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
                ->info('Throws a not found error when a read operation finds no data.')
                ->canBeDisabled()
            ->end()
        ->end();

    if (\class_exists(EasyErrorHandlerBundle::class)) {
        $easyErrorHandlerDefinition = $rootNode->children()
            ->arrayNode('easy_error_handler')
                ->info('Builds API Platform error responses with the error response builders of this bundle. '
                    . 'Only when EasyErrorHandlerBundle is enabled. '
                    . 'Also enables collect_denormalization_errors in the API Platform defaults.')
                ->canBeDisabled()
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
