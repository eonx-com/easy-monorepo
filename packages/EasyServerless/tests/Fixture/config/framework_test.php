<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface as MessengerSerializerInterface;
use Symfony\Component\Serializer\SerializerInterface;

return static function (ContainerConfigurator $containerConfigurator): void {
    $services = $containerConfigurator->services();
    $services->alias(MessengerSerializerInterface::class, 'messenger.transport.native_php_serializer');

    $config = [
        'messenger' => true,
        'test' => true,
    ];

    // The tests do not use the Serializer. When it is enabled, the container fails to compile in the monorepo,
    // where the Validator component is installed but not enabled: the "argument_resolver.request_payload" service
    // then references the missing "validator.translation_domain" parameter. Since Symfony 8.2, the "serializer"
    // configuration is handled by SerializerBundle and fails when the Serializer component is not installed
    if (\interface_exists(SerializerInterface::class)) {
        $config['serializer'] = [
            'enabled' => false,
        ];
    }

    $containerConfigurator->extension('framework', $config);
};
