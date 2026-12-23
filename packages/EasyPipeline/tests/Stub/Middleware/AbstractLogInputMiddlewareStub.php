<?php
declare(strict_types=1);

namespace EonX\EasyPipeline\Tests\Stub\Middleware;

use EonX\EasyPipeline\Logger\MiddlewareLoggerAwareInterface;
use EonX\EasyPipeline\Logger\MiddlewareLoggerAwareTrait;
use EonX\EasyPipeline\Middleware\MiddlewareInterface;

abstract class AbstractLogInputMiddlewareStub implements MiddlewareInterface, MiddlewareLoggerAwareInterface
{
    use MiddlewareLoggerAwareTrait;

    public function handle(mixed $input, callable $next): mixed
    {
        $this->log($input);

        return $next($input);
    }
}
