<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Bundle\Enum\BundleParam;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('monolog', [
        'handlers' => [
            'bugsnag_fingers_crossed' => [
                'action_level' => 'error',
                'handler' => BundleParam::BugsnagHandlerName->value,
                'type' => 'fingers_crossed',
            ],
            BundleParam::BugsnagHandlerName->value => [
                'nested' => true,
            ],
        ],
    ]);
};
