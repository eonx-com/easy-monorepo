<?php
declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use EonX\EasyEncryption\Tests\Fixture\App\Message\EncryptableMessage;
use EonX\EasyEncryption\Tests\Fixture\App\Message\SomeMessage;
use stdClass;

/**
 * @see \EonX\EasyEncryption\Tests\Unit\Encryptable\Serializer\EncryptableAwareMessengerSerializerTest::testDecodeThrowsWhenFullyEncryptedMessageHasNoBody
 * @see \EonX\EasyEncryption\Tests\Unit\Encryptable\Serializer\EncryptableAwareMessengerSerializerTest::testEncodeSucceedsWithFullyEncryptedMessage
 * @see \EonX\EasyEncryption\Tests\Unit\Encryptable\Serializer\EncryptableAwareMessengerSerializerTest::testEncodeThrowsWhenEncryptableMessageIsFullyEncrypted
 */
return App::config([
    'easy_encryption' => [
        'fully_encrypted_messages' => [
            EncryptableMessage::class,
            SomeMessage::class,
            stdClass::class,
        ],
    ],
]);
