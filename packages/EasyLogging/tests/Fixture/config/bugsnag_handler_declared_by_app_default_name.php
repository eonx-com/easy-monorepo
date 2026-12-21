<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Bugsnag\Client;
use EonX\EasyLogging\Bundle\Enum\BundleParam;
use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;
use EonX\EasyLogging\Resolver\BugsnagSeverityResolver;

return static function (ContainerConfigurator $containerConfigurator): void {
    // Loaded on top of bugsnag_handler_disabled.php
    $containerConfigurator->services()
        ->set(BugsnagMonologHandler::class)
        ->args([inline_service(BugsnagSeverityResolver::class), service(Client::class)]);

    $containerConfigurator->extension('monolog', [
        'handlers' => [
            BundleParam::BugsnagHandlerName->value => [
                'type' => 'service',
                'id' => BugsnagMonologHandler::class,
            ],
        ],
    ]);
};
