<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Resetter;

use Symfony\Contracts\Service\ResetInterface;

final class ServicesResetterStub implements ResetInterface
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
