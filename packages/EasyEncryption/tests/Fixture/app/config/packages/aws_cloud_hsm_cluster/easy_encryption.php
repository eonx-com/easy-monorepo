<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyEncryption\Tests\Unit\Bundle\EasyEncryptionBundleTest::testAwsCloudHsmClusterConfigSucceeds
 */
return App::config([
    'easy_encryption' => [
        'aws_cloud_hsm_encryptor' => [
            'ca_cert_file' => env('TEST_CLOUD_HSM_DIR') . '/ca.crt',
            'cluster_id' => 'cluster-abcdefghijk',
            'enabled' => true,
            'region' => 'us-east-1',
            'role_arn' => 'arn:aws:iam::123456789012:role/some-role',
            'use_aws_cloud_hsm_configure_tool' => false,
            'user_pin' => 'some-user:some-pin',
        ],
    ],
]);
