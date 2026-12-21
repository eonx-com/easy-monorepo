<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Bundle\Enum\ConfigServiceId;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('monolog', [
        'handlers' => [
            'bugsnag' => [
                'type' => 'service',
                'id' => ConfigServiceId::BugsnagMonologHandler->value,
                'channels' => ['other'],
            ],
        ],
    ]);
};
