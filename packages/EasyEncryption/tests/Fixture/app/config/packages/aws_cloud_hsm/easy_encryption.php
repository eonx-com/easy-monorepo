<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyEncryption\Tests\Unit\Bundle\EasyEncryptionBundleTest::testAwsCloudHsmConfigSucceeds
 */
return App::config([
    'easy_encryption' => [
        'aws_cloud_hsm_encryptor' => [
            'aad' => 'some-aad',
            'ca_cert_file' => env('TEST_CLOUD_HSM_DIR') . '/ca.crt',
            'cluster_type' => 'hsm2m',
            'disable_key_availability_check' => true,
            'enabled' => true,
            'ip_address' => '10.0.0.1',
            'region' => 'us-east-1',
            'sdk_options' => [
                '--log-level' => 'warn',
            ],
            'server_client_cert_file' => env('TEST_CLOUD_HSM_DIR') . '/client.crt',
            'server_client_key_file' => env('TEST_CLOUD_HSM_DIR') . '/client.key',
            'server_port' => '2225',
            'sign_key_name' => 'some-sign-key',
            'use_aws_cloud_hsm_configure_tool' => false,
            'user_pin' => 'some-user:some-pin',
        ],
        'default_key_name' => 'some-key',
    ],
]);
