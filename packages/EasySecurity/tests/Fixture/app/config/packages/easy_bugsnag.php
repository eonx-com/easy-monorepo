<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $container): void {
    if ($container->env() === 'test_easy_bugsnag_bundle_missing') {
        return;
    }

    $container->extension('easy_bugsnag', [
        'api_key' => 'some-bugsnag-api-key',
    ]);
};
