<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Fixture\App\Processor;

use Closure;
use EonX\EasyLock\Common\Locker\ProcessWithLockTrait;
use EonX\EasyLock\Common\ValueObject\WithLockDataInterface;

final class WithLockProcessor
{
    use ProcessWithLockTrait;

    /**
     * @template T
     *
     * @param \Closure(): T $func
     *
     * @return T|null
     */
    public function process(WithLockDataInterface $withLockData, Closure $func): mixed
    {
        return $this->processWithLock($withLockData, $func);
    }
}
