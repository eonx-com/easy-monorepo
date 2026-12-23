<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Monolog\Handler\TestHandler;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set('some-handler', TestHandler::class);

    $containerConfigurator->extension('monolog', [
        'handlers' => [
            'some_handler' => [
                'type' => 'service',
                'id' => '%handler_id_bundle.handler_id%',
            ],
        ],
    ]);
};
