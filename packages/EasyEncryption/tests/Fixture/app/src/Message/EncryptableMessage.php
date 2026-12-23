<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\App\Message;

use EonX\EasyEncryption\Encryptable\Attribute\EncryptableField;
use EonX\EasyEncryption\Encryptable\Encryptable\EncryptableInterface;
use EonX\EasyEncryption\Encryptable\Encryptable\EncryptableTrait;

final class EncryptableMessage implements EncryptableInterface
{
    use EncryptableTrait;

    public function __construct(
        #[EncryptableField(fieldName: 'card_holder')]
        public string $cardHolder,
        public string $reference,
    ) {}
}
