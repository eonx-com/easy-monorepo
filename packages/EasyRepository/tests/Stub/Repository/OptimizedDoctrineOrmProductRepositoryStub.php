<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Repository;

use EonX\EasyRepository\Repository\AbstractOptimizedDoctrineOrmRepository;
use EonX\EasyRepository\Tests\Stub\Entity\Product;

final class OptimizedDoctrineOrmProductRepositoryStub extends AbstractOptimizedDoctrineOrmRepository
{
    protected function getEntityClass(): string
    {
        return Product::class;
    }
}
