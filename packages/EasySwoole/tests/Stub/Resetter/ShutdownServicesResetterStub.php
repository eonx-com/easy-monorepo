<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Resetter;

use Symfony\Contracts\Service\ShutdownInterface;

final class ShutdownServicesResetterStub implements ShutdownInterface
{
    /**
     * @var bool[]
     */
    private array $calls = [];

    /**
     * @return bool[]
     */
    public function getCalls(): array
    {
        return $this->calls;
    }

    public function reset(bool $shutdown = false): void
    {
        $this->calls[] = $shutdown;
    }
}
