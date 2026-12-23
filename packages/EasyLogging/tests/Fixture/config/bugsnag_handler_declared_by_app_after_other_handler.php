<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('monolog', [
        'handlers' => [
            'some_handler' => [
                'type' => 'test',
            ],
            'some_bugsnag_handler' => [
                'type' => 'service',
                'id' => BugsnagMonologHandler::class,
                'channels' => ['other'],
            ],
        ],
    ]);
};
