<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('monolog', [
        'handlers' => [
            'with_priority' => [
                'priority' => 10,
                'type' => 'test',
            ],
        ],
    ]);
};
