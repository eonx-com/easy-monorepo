<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Repository;

use EonX\EasyRepository\Repository\AbstractPaginatedDoctrineOrmRepository;
use EonX\EasyRepository\Tests\Stub\Entity\Item;

final class PaginatedDoctrineOrmItemRepositoryStub extends AbstractPaginatedDoctrineOrmRepository
{
    protected function getEntityClass(): string
    {
        return Item::class;
    }
}
