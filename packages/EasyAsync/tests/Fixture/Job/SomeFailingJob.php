<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\Job;

use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class SomeFailingJob implements ShouldQueue
{
    /**
     * @param class-string<\Throwable> $throwableClass
     */
    public function __construct(
        private string $throwableClass,
    ) {}

    public function handle(): never
    {
        throw new $this->throwableClass();
    }
}
