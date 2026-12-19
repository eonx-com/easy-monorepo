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
                ->info('Configures the EasyBugsnag integration. When enabled, EasyBugsnagBundle must be registered.')
                ->canBeDisabled('Set to false to stop adding a Bugsnag breadcrumb for each sent HTTP request.')
            ->end()
            ->arrayNode('modifiers')
                ->info('Configures the request data modifiers that change requests before they are sent.')
                ->canBeDisabled('Set to false to stop applying request data modifiers.')
                ->children()
                    ->arrayNode('whitelist')
                        ->info('Modifier classes to apply. When empty, all modifiers apply.')
                        ->stringPrototype()->end()
                    ->end()
                ->end()
            ->end()
            ->arrayNode('psr_logger')
                ->info('Configures logging of sent HTTP requests. When enabled, a PSR-3 logger must be available.')
                ->canBeDisabled('Set to false to stop logging each sent HTTP request.')
            ->end()
        ->end();
};
