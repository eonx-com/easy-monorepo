<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->arrayNode('app_metric')
                ->info('Registers the client that sends app metrics as log records.')
                ->canBeDisabled()
                ->children()
                    ->stringNode('namespace')
                        ->info('Prefix of the metric names and dimensions. A metric can set its own namespace.')
                        ->defaultNull()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('assets_separate_domain')
                ->info('Uses a separate domain for the asset URLs.')
                ->canBeDisabled()
                ->children()
                    ->stringNode('url')
                        ->info('Base URL added before the asset paths.')
                        ->defaultValue('%env(ASSETS_URL)%')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('console')
                ->info('Registers the output factory for the console commands that run in Lambda.')
                ->canBeDisabled()
            ->end()
            ->arrayNode('datadog')
                ->canBeDisabled()
                ->info(
                    'When the ddtrace extension is loaded, adds PHP runtime information to the Datadog root span. '
                    . 'With BrefMessengerBundle, starts a trace for each SQS message that has the Datadog context '
                    . 'of its sender. The trace continues or links to the trace that sent the message.'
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
                        ->info('Seconds added to the remaining Lambda invocation time to get the lock TTL limit.')
                        ->defaultValue(5)
                        ->min(0)
                    ->end()
                ->end()
            ->end()
            ->arrayNode('health')
                ->info('Adds the health check route and checkers. '
                    . 'Import the route with the "easy_serverless.route_type" type.')
                ->canBeDisabled()
            ->end()
            ->arrayNode('monolog')
                ->info('Adds "source: php" to the extra data of log records. Only when Monolog is installed.')
                ->canBeDisabled()
            ->end()
            ->arrayNode('sqs')
                ->info('Configures the handling of SQS messages. Only when BrefMessengerBundle is enabled.')
                ->addDefaultsIfNotSet()
                ->children()
                    ->arrayNode('reset_services')
                        ->canBeDisabled()
                        ->info('Resets the Symfony services between messages.')
                    ->end()
                ->end()
            ->end()
            ->arrayNode('security_headers')
                ->info('Configures the security headers added to responses in Lambda, when not already set.')
                ->canBeDisabled()
            ->end()
            ->arrayNode('state')
                ->info('Configures the state checks after each invocation in Lambda. '
                    . 'Set enabled to false to stop the checks.')
                ->canBeDisabled()
                ->children()
                    ->booleanNode('check')
                        ->defaultTrue()
                        ->info('Enable state check after each invocation.')
                    ->end()
                ->end()
        ->end();
};
