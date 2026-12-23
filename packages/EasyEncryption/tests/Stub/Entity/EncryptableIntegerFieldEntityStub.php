<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\Entity;

use EonX\EasyEncryption\Encryptable\Attribute\EncryptableField;
use EonX\EasyEncryption\Encryptable\Encryptable\EncryptableInterface;
use EonX\EasyEncryption\Encryptable\Encryptable\EncryptableTrait;

final class EncryptableIntegerFieldEntityStub implements EncryptableInterface
{
    use EncryptableTrait;

    #[EncryptableField]
    private int $code = 123;

    public function getCode(): int
    {
        return $this->code;
    }
}
