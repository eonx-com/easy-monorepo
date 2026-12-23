<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
use EonX\EasySwoole\Tests\Fixture\App\Encryptor\AwsCloudHsmEncryptor;
use EonX\EasySwoole\Tests\Stub\Resetter\ServicesResetterStub;
use Monolog\Handler\TestHandler;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->defaults()
        ->autoconfigure()
        ->autowire();

    $services
        ->load('EonX\\EasySwoole\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude(['../src/Entity', '../src/Kernel']);

    $services->alias(EncryptorInterface::class, AwsCloudHsmEncryptor::class);

    $services->set('app.resettable_service', ServicesResetterStub::class)
        ->public();

    $services->set('app.test_handler', TestHandler::class)
        ->public();
};
