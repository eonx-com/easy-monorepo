<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyEncryption\Tests\Stub\Resolver\EncryptionKeyResolverStub;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(EncryptionKeyResolverStub::class)
        ->autoconfigure()
        ->arg('$config', [
            'some-custom-key' => 'some-key-of-exactly-32-bytes-len',
        ]);
};
