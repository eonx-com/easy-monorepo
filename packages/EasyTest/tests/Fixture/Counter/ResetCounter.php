<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\Counter;

use Symfony\Contracts\Service\ResetInterface;

final class ResetCounter implements ResetInterface
{
    private int $count = 0;

    public function getCount(): int
    {
        return $this->count;
    }

    public function reset(): void
    {
        $this->count++;
    }
}
