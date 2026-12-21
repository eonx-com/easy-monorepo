<?php
declare(strict_types=1);

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;

return static function (DefinitionConfigurator $definition) {
    $definition->rootNode()
        ->children()
            ->booleanNode('decorate_default_client')
                ->info('When true, the default Symfony HTTP client transport dispatches request events.')
                ->defaultFalse()
            ->end()
            ->booleanNode('decorate_easy_webhook_client')
                ->info('When true, the EasyWebhook HTTP client dispatches request events. Only with EasyWebhook.')
                ->defaultFalse()
            ->end()
            ->booleanNode('decorate_messenger_sqs_client')
                ->info('When true, the Messenger SQS transport uses the default HTTP client. Only with SQS Messenger. '
                    . 'Request events also need decorate_default_client.')
                ->defaultFalse()
            ->end()
            ->arrayNode('easy_bugsnag')
                ->info('Adds a Bugsnag breadcrumb for each HTTP request that dispatches request events '
                    . '(see decorate_default_client). Requires EasyBugsnagBundle.')
                ->canBeDisabled()
            ->end()
            ->arrayNode('modifiers')
                ->info('Applies the request data modifiers that change requests before they are sent.')
                ->canBeDisabled()
                ->children()
                    ->arrayNode('whitelist')
                        ->info('Modifier classes to apply. When empty, all modifiers apply.')
                        ->stringPrototype()->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('psr_logger')
                ->info('Logs each HTTP request that dispatches request events (see decorate_default_client). '
                    . 'Requires a PSR-3 logger.')
                ->canBeDisabled()
            ->end()
        ->end();
};
