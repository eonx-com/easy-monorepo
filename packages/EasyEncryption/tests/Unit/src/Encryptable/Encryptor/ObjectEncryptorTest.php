<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit\Encryptable\Encryptor;

use EonX\EasyEncryption\Encryptable\Encryptor\ObjectEncryptorInterface;
use EonX\EasyEncryption\Tests\Stub\Entity\EncryptableEntityStub;
use EonX\EasyEncryption\Tests\Unit\AbstractSymfonyTestCase;

final class ObjectEncryptorTest extends AbstractSymfonyTestCase
{
    public function testEncryptSucceedsWithSeveralFields(): void
    {
        $sut = self::getService(ObjectEncryptorInterface::class);
        $entity = new EncryptableEntityStub('John@Example.com', ' Jane.Doe ', ' AbC123 ');

        $sut->encrypt($entity);

        self::assertSame(
            '021490d584cc1ecd371c25e09464e3d12c2d8af35781085175897147de41d390'
            . 'ed687f1acdb67df577636bd8c995a9475803f860813824d39e0e1b8a06bb0b8e',
            $entity->getEmail()
        );
        self::assertSame(
            '5b5b7b2b2740f83af08185b2d5bd50c1a26574f9dd6a583747cef09e7ab4132f'
            . '2b04d58218c6ec335d5c34d356f9a690d0313b45dfe9b751a1e1178bc9321b8c',
            $entity->getUsername()
        );
        self::assertSame(
            'b61c3c45a8782f200563b3ec2cbe591dad450d50399c29faf13eb82080a40c76'
            . 'c1c51e538ee88078723008ccbfd65d3e72fd6d802c0521c9cc926a72325a4382',
            $entity->getCaseSensitiveCode()
        );
        $sut->decrypt($entity);
        self::assertSame('John@Example.com', $entity->getEmail());
        self::assertSame(' Jane.Doe ', $entity->getUsername());
        self::assertSame(' AbC123 ', $entity->getCaseSensitiveCode());
    }
}
