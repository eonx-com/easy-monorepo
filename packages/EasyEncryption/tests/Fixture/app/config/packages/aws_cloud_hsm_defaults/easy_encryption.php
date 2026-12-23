<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyEncryption\Tests\Unit\Bundle\EasyEncryptionBundleTest::testAwsCloudHsmDefaultConfigSucceeds
 */
return App::config([
    'easy_encryption' => [
        'aws_cloud_hsm_encryptor' => [
            'ca_cert_file' => env('TEST_CLOUD_HSM_DIR') . '/ca.crt',
            'enabled' => true,
            'ip_address' => '10.0.0.1',
            'user_pin' => 'some-user:some-pin',
        ],
    ],
]);
