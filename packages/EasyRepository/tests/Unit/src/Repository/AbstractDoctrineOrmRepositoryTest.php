<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use EonX\EasyRepository\Tests\Stub\Repository\DoctrineOrmItemRepositoryStub;
use EonX\EasyRepository\Tests\Stub\Repository\DoctrineOrmRepositoryStub;
use UnexpectedValueException;

final class AbstractDoctrineOrmRepositoryTest extends AbstractDoctrineOrmRepositoryTestCase
{
    public function testConstructorThrowsExceptionWhenEntityHasNoManager(): void
    {
        /** @var \Doctrine\Persistence\ManagerRegistry $registry */
        $registry = self::getContainer()->get('doctrine');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('No manager found for entity class "stdClass".');

        new DoctrineOrmRepositoryStub($registry);
    }

    protected static function getRepositoryClass(): string
    {
        return DoctrineOrmItemRepositoryStub::class;
    }
}
