<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $containerConfigurator): void {
    $containerConfigurator->extension('easy_encryption', [
        'aws_cloud_hsm_encryptor' => [
            'ca_cert_file' => '/path/to/ca.crt',
            'cluster_type' => 'hsm2m',
            'enabled' => true,
            'server_port' => 2225,
        ],
    ]);
};
