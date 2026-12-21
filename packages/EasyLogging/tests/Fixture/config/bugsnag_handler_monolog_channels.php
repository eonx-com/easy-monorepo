<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Bundle\Enum\BundleParam;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('monolog', [
        'handlers' => [
            BundleParam::BugsnagHandlerName->value => [
                'type' => 'service',
                'channels' => ['other'],
            ],
        ],
    ]);
};
