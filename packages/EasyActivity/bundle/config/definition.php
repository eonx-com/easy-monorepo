<?php
declare(strict_types=1);

use EonX\EasyActivity\Common\Enum\ActivityAction;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('easy_doctrine')
                ->info('Configures the EasyDoctrine integration. Only when EasyDoctrineBundle is enabled.')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('subscriber')
                        ->info('Configures the subscriber that logs activity on EasyDoctrine entity events.')
                        ->canBeDisabled('Set to false to start the subscriber disabled. enable() turns it on.')
                    ->end()
                ->end()
            ->end()
            ->stringNode('table_name')
                ->defaultValue('easy_activity_logs')
                ->info('The name for table with logs. Defaults to "easy_activity_logs".')
            ->end()
            ->arrayNode('disallowed_properties')
                ->defaultValue([])
                ->stringPrototype()->end()
                ->info('Property names disallowed to be stored in store.')
            ->end()
            ->arrayNode('fully_serializable_properties')
                ->defaultValue([])
                ->stringPrototype()->end()
                ->info('Property names that should be fully serialized.')
            ->end()
            ->arrayNode('subjects')
                ->info('Entities to log activity for, keyed by entity class.')
                ->useAttributeAsKey('entity')
                ->arrayPrototype()
                    ->children()
                        ->stringNode('type')
                            ->info('Subject type. When not set, the entity class name is used.')
                        ->end()
                        ->arrayNode('allowed_actions')
                            ->defaultValue([])
                            ->info('Subjects with the specified action names allowed to be stored in store.')
                            ->validate()
                                ->ifArray()
                                ->then(static function (array $actions) {
                                    foreach ($actions as $action) {
                                        if (\is_string($action) === false
                                            && $action instanceof ActivityAction === false
                                        ) {
                                            $errorMessage = 'Value of allowed action should be a string type or '
                                                . 'instance of ActivityAction.';

                                            throw new InvalidTypeException($errorMessage);
                                        }
                                    }

                                    return $actions;
                                })
                            ->end()
                            ->prototype('variable')->end()
                        ->end()
                        ->arrayNode('disallowed_properties')
                            ->defaultValue([])
                            ->info('Property names disallowed to be stored in store.')
                            ->stringPrototype()->end()
                        ->end()
                        ->arrayNode('allowed_properties')
                            ->info('Property names allowed to be stored in store.')
                            ->defaultValue([])
                            ->beforeNormalization()
                                ->ifArray()
                                ->then(static function (array $properties) {
                                    $result = [];
                                    foreach ($properties as $key => $property) {
                                        if (\is_array($property)) {
                                            $key = \array_key_first($property);
                                            $property = \reset($property);
                                        }

                                        $result[$key] = $property;
                                    }

                                    return $result;
                                })
                            ->end()
                            ->validate()
                                ->ifArray()
                                ->then(static function (array $properties) {
                                    foreach ($properties as $key => $property) {
                                        if (\is_string($key) === true && \is_array($property) === false) {
                                            $errorMessage = 'Value of named property should be an array type.';

                                            throw new InvalidTypeException($errorMessage);
                                        }
                                    }

                                    return $properties;
                                })
                            ->end()
                            ->prototype('variable')->end()
                        ->end()
                        ->arrayNode('fully_serializable_properties')
                            ->defaultValue([])
                            ->stringPrototype()->end()
                            ->info('Property names that should be fully serialized.')
                        ->end()
                        ->arrayNode('nested_object_allowed_properties')
                            ->defaultValue([])
                            ->info('Property names allowed to be stored in store for nested objects.')
                            ->prototype('variable')
                                ->validate()
                                    ->always()
                                    ->then(static function ($property) {
                                        if (\is_array($property) === false) {
                                            $errorMessage = 'Property should be an array type';

                                            throw new InvalidTypeException($errorMessage);
                                        }

                                        return $property;
                                    })
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end()
        ->end()
    ->end();
};
