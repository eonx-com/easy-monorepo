<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('app_metric')
                ->canBeDisabled()
                ->children()
                    ->stringNode('namespace')
                        ->defaultNull()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('assets_separate_domain')
                ->canBeDisabled()
                ->children()
                    ->stringNode('url')
                        ->defaultValue('%env(ASSETS_URL)%')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('console')
                ->canBeDisabled()
            ->end()
            ->arrayNode('datadog')
                ->canBeDisabled()
                ->info(
                    'When the ddtrace extension is loaded, add PHP runtime information to the Datadog root span, '
                    . 'and continue the trace that sent the message for each SQS record.'
                )
            ->end()
            ->arrayNode('easy_lock')
                ->canBeDisabled()
                ->info(
                    'When EasyLockBundle is enabled, limit the TTL of the locks acquired with processWithLock() '
                    . 'to the remaining time of the Lambda invocation plus the margin.'
                )
                ->children()
                    ->integerNode('ttl_margin_seconds')
                        ->defaultValue(5)
                        ->min(0)
                    ->end()
                ->end()
            ->end()
            ->arrayNode('health')
                ->canBeDisabled()
            ->end()
            ->arrayNode('monolog')
                ->canBeDisabled()
            ->end()
            ->arrayNode('sqs')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('reset_services')
                        ->canBeDisabled()
                        ->info('Enable resetting Symfony services between serverless message handling.')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('security_headers')
                ->canBeDisabled()
            ->end()
            ->arrayNode('state')
                ->canBeDisabled()
                ->children()
                    ->booleanNode('check')
                        ->defaultTrue()
                        ->info('Enable state check after each invocation.')
                        ->setDeprecated(
                            'eonx-com/easy-serverless',
                            '7.2',
                            'The child node "%node%" at path "%path%" is deprecated.'
                            . ' Set "enabled" to false to stop the state checks.'
                        )
                    ->end()
                ->end()
        ->end();
};
