<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\App\Encryptor;

use EonX\EasyEncryption\AwsCloudHsm\Encryptor\AwsCloudHsmEncryptorInterface;
use EonX\EasyEncryption\Common\ValueObject\DecryptedString;
use LogicException;

final class AwsCloudHsmEncryptor implements AwsCloudHsmEncryptorInterface
{
    public function decrypt(string $text): DecryptedString
    {
        throw new LogicException('Not used.');
    }

    public function decryptRaw(string $text, array|string|null $key = null): string
    {
        throw new LogicException('Not used.');
    }

    public function encrypt(string $text, ?string $keyName = null): string
    {
        throw new LogicException('Not used.');
    }

    public function encryptRaw(string $text, array|string|null $key = null): string
    {
        throw new LogicException('Not used.');
    }

    public function init(): void
    {
        echo 'AWS CloudHSM is initialized' . \PHP_EOL;
    }

    public function reset(): void
    {
        throw new LogicException('Not used.');
    }

    public function sign(string $text, ?string $keyName = null): string
    {
        throw new LogicException('Not used.');
    }
}
