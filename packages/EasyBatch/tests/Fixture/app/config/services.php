<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyEncryption\Common\Resolver\SimpleEncryptionKeyResolver;
use EonX\EasyTest\Messenger\Factory\InMemoryPersistentTransportFactory;
use Psr\Log\NullLogger;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->load('EonX\\EasyBatch\\Tests\\Fixture\\App\\', '../src/*')
        ->exclude([
            '../src/Exception',
            '../src/Kernel',
            '../src/Listener',
            '../src/Message',
            '../src/Strategy',
            '../src/Transformer',
            '../src/ValueObject',
        ]);

    $services->set(InMemoryPersistentTransportFactory::class);

    $services->set('logger', NullLogger::class);

    $services->set(SimpleEncryptionKeyResolver::class)
        ->arg('$keyName', 'another-key')
        ->arg('$encryptionKey', 'another-encryption-key-32-chars!');
};
