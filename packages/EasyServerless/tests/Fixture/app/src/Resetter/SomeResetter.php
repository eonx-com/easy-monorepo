<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Resetter;

use Symfony\Contracts\Service\ResetInterface;

final class SomeResetter implements ResetInterface
{
    private int $resetCount = 0;

    public function getResetCount(): int
    {
        return $this->resetCount;
    }

    public function reset(): void
    {
        $this->resetCount++;
    }
}
