<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->parameters()
        ->set('env(EASY_UTILS_USE_DEFAULT_KEYS_TO_MASK)', '0');

    $containerConfigurator->extension('easy_utils', [
        'sensitive_data_sanitizer' => [
            'keys_to_mask' => ['custom'],
            'use_default_keys_to_mask' => '%env(bool:EASY_UTILS_USE_DEFAULT_KEYS_TO_MASK)%',
        ],
    ]);
};
