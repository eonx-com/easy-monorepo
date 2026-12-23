<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\ValueObject;

final readonly class Pkcs11MechanismStub
{
    public function __construct(
        public int $id,
        public ?Pkcs11GcmParamsStub $params = null,
    ) {}
}
