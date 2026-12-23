<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

/**
 * @see \EonX\EasyEncryption\Tests\Unit\Bundle\EasyEncryptionBundleTest::testEncryptThrowsWithoutDefaultKeyResolvers
 */
return App::config([
    'easy_encryption' => [
        'use_default_key_resolvers' => false,
    ],
]);
