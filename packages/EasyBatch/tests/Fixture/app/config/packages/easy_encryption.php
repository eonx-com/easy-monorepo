<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    if ($containerConfigurator->env() === 'no_easy_encryption') {
        return;
    }

    $containerConfigurator->extension('easy_encryption', [
        'default_encryption_key' => 'some-encryption-key-of-32-chars!',
    ]);
};
