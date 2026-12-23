<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\Job;

use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class SomeJob implements ShouldQueue
{
    public function handle(): void {}
}
