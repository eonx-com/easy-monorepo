<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Middleware;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;

final class MiddlewareStub implements Middleware
{
    private ?Driver $wrappedDriver = null;

    public function getWrappedDriver(): ?Driver
    {
        return $this->wrappedDriver;
    }

    public function wrap(Driver $driver): Driver
    {
        $this->wrappedDriver = $driver;

        return $driver;
    }
}
