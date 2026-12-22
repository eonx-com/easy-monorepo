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
                ->canBeDisabled()
            ->end()
            ->arrayNode('output_sanitizer')
                ->canBeEnabled()
            ->end()
            ->arrayNode('reject_existing_resources_in_nested_input')
                ->info('Reject an "id" or an IRI that references an existing resource in nested input')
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
                ->canBeDisabled()
            ->end()
        ->end();

    if (\class_exists(EasyErrorHandlerBundle::class)) {
        $easyErrorHandlerDefinition = $rootNode->children()
            ->arrayNode('easy_error_handler')
                ->canBeDisabled()
                ->children();

        $easyErrorHandlerDefinition->append(
            new NodeBuilder()
                ->arrayNode('custom_serializer_exceptions')
                    ->info('Custom serializer exceptions to be handled by '
                       . ApiPlatformErrorResponseBuilderInterface::class)
                    ->arrayPrototype()
                        ->children()
                            ->stringNode('class')->isRequired()->end()
                            ->stringNode('message_pattern')->isRequired()->end()
                            ->stringNode('violation_message')->isRequired()->end()
                        ->end()
                    ->end()
        );

        $easyErrorHandlerDefinition->append(
            new NodeBuilder()
                ->variableNode('validation_error_code')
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
