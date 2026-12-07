<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('doctrine', [
        'dbal' => [
            // The logger of the test kernel writes to the output
            'logging' => false,
            'url' => 'sqlite:///:memory:',
        ],
    ]);
};
