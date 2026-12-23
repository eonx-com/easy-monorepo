<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\ValueObject;

final readonly class Pkcs11GcmParamsStub
{
    public function __construct(
        public string $iv,
        public string $aad,
        public int $tagLength,
    ) {}
}
