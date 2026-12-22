<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Repository;

use EonX\EasyRepository\Repository\AbstractDoctrineOrmRepository;
use EonX\EasyRepository\Tests\Stub\Entity\Item;

final class DoctrineOrmItemRepositoryStub extends AbstractDoctrineOrmRepository
{
    protected function getEntityClass(): string
    {
        return Item::class;
    }
}
