<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\Job;

use Illuminate\Contracts\Queue\ShouldQueue;
use Psr\Log\LoggerInterface;

final class SomeJob implements ShouldQueue
{
    public const string LOG_MESSAGE = 'Some job is handled.';

    public function handle(LoggerInterface $logger): void
    {
        $logger->info(self::LOG_MESSAGE);
    }
}
