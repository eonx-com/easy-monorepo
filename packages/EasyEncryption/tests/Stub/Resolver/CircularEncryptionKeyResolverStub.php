<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\Resolver;

use EonX\EasyEncryption\Common\Provider\EncryptionKeyProviderInterface;
use EonX\EasyEncryption\Common\Resolver\AbstractEncryptionKeyResolver;
use ParagonIE\Halite\EncryptionKeyPair;
use ParagonIE\Halite\Symmetric\EncryptionKey;
use RuntimeException;

final class CircularEncryptionKeyResolverStub extends AbstractEncryptionKeyResolver
{
    private bool $isResolving = false;

    private ?EncryptionKeyProviderInterface $keyProvider = null;

    public function setKeyProvider(EncryptionKeyProviderInterface $keyProvider): void
    {
        $this->keyProvider = $keyProvider;
    }

    public function supportsKey(string $keyName): bool
    {
        return true;
    }

    protected function doResolveKey(string $keyName): EncryptionKey|EncryptionKeyPair
    {
        if ($this->isResolving || $this->keyProvider === null) {
            throw new RuntimeException('The circular reference is not detected.');
        }

        $this->isResolving = true;

        return $this->keyProvider->getKey($keyName);
    }
}
