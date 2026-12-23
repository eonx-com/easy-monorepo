<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\Runner;

use Closure;
use OpenSwoole\Coroutine;
use Throwable;

final class CoroutineRunner
{
    /**
     * @template TResult
     *
     * @param \Closure(): TResult $closure
     *
     * @return TResult
     */
    public static function run(Closure $closure): mixed
    {
        $results = [];
        $throwable = null;
        Coroutine::run(static function () use ($closure, &$results, &$throwable): void {
            try {
                $results[] = $closure();
            } catch (Throwable $caughtThrowable) {
                $throwable = $caughtThrowable;
            }
        });

        if ($throwable !== null) {
            throw $throwable;
        }

        return $results[0];
    }
}
