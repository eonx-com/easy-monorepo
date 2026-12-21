<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Bundle\Enum\BundleParam;
use Monolog\Handler\NullHandler;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set('app.null_handler', NullHandler::class);

    $containerConfigurator->extension('monolog', [
        'handlers' => [
            BundleParam::BugsnagHandlerName->value => [
                'id' => 'app.null_handler',
            ],
        ],
    ]);
};
