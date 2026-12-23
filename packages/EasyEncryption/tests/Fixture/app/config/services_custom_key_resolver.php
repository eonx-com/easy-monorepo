<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyEncryption\Bundle\Enum\ConfigTag;
use EonX\EasyEncryption\Tests\Stub\Resolver\EncryptionKeyResolverStub;
use stdClass;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set('some_foreign_service', stdClass::class)
        ->tag(ConfigTag::EncryptionKeyResolver->value);

    $services->set(EncryptionKeyResolverStub::class)
        ->autoconfigure()
        ->arg('$config', [
            'some-custom-key' => 'some-key-of-exactly-32-bytes-len',
        ]);
};
