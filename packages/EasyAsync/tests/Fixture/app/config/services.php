<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyAsync\Messenger\Decoder\MessageBodyDecoderInterface;
use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('EonX\\EasyAsync\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Kernel/ApplicationKernel.php',
            '../src/**/ApiResource',
            '../src/**/CompilerPass',
            '../src/**/Config',
            '../src/**/DataTransferObject',
            '../src/**/Entity',
            '../src/**/Message',
        ]);

    $services->set(LogCollectorProcessor::class);

    $services->alias('test.message_body_decoder', MessageBodyDecoderInterface::class)
        ->public();
};
