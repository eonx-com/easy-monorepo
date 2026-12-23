<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyEncryption\Tests\Unit\Bundle\EasyEncryptionBundleTest::testCustomConfigSucceeds
 */
return App::config([
    'easy_encryption' => [
        'default_encryption_key' => 'some-key-that-needs-a-salt',
        'default_hash_normalizations' => 'trim',
        'default_key_name' => 'some-key-name',
        'default_salt' => 'some-16-byte-slt',
        'max_chunk_size' => 5,
    ],
]);
