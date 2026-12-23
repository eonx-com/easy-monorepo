<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyEncryption\Encryptable\Serializer\EncryptableAwareMessengerSerializer;
use EonX\EasyEncryption\Tests\Fixture\App\Listener\CustomerEmailListener;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();

    $services->set(CustomerEmailListener::class)
        ->autoconfigure()
        ->public();

    $services->alias('test.messenger_serializer', EncryptableAwareMessengerSerializer::class)
        ->public();
};
