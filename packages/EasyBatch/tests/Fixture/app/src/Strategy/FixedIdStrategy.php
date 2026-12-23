<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Strategy;

use EonX\EasyBatch\Common\Strategy\BatchObjectIdStrategyInterface;

final readonly class FixedIdStrategy implements BatchObjectIdStrategyInterface
{
    public function __construct(
        private string $id,
    ) {}

    public function generateId(): string
    {
        return $this->id;
    }
}
