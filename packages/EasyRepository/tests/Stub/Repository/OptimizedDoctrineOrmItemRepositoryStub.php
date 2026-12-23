<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Repository;

use EonX\EasyRepository\Repository\AbstractOptimizedDoctrineOrmRepository;
use EonX\EasyRepository\Tests\Stub\Entity\Item;

final class OptimizedDoctrineOrmItemRepositoryStub extends AbstractOptimizedDoctrineOrmRepository
{
    protected function getEntityClass(): string
    {
        return Item::class;
    }
}
