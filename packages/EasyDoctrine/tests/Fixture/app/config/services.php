<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyDoctrine\AwsRds\Provider\AwsRdsAuthTokenProviderInterface;
use EonX\EasyDoctrine\Tests\Fixture\App\Processor\WithEntityManagerProcessor;
use EonX\EasyDoctrine\Tests\Fixture\App\Provider\DummyAwsRdsAuthTokenProvider;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandler;
use EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub;
use Psr\Log\NullLogger;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services->load('EonX\\EasyDoctrine\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Kernel/ApplicationKernel.php',
            '../src/Migration',
            '../src/Provider/DummyAwsRdsAuthTokenProvider.php',
            '../src/StreamWrapper',
            '../src/**/ApiResource',
            '../src/**/Config',
            '../src/**/DataTransferObject',
            '../src/**/Entity',
        ]);

    $services->set(AwsRdsAuthTokenProviderInterface::class, DummyAwsRdsAuthTokenProvider::class);

    $services->set('logger', NullLogger::class);

    $services->set(TraceableErrorHandler::class)
        ->decorate(ErrorHandlerInterface::class)
        ->public();

    $services->set(WithEntityManagerProcessor::class)
        ->public();

    $services->set(EventDispatcherStub::class)
        ->decorate(EventDispatcherInterface::class)
        ->public();
};
