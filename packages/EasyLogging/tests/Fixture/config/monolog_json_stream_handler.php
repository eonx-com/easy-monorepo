<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyLogging\Bundle\Enum\ConfigServiceId;
use EonX\EasyLogging\Tests\Stub\Processor\SensitiveExtraProcessorStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->services()
        ->set(SensitiveExtraProcessorStub::class)
        ->tag('monolog.processor', ['priority' => -10]);

    $containerConfigurator->extension('monolog', [
        'handlers' => [
            'main' => [
                'type' => 'stream',
                'path' => '%kernel.logs_dir%/some-log.json',
                'formatter' => ConfigServiceId::JsonFormatter->value,
            ],
        ],
    ]);
};
