<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Provider;

use EonX\EasySchedule\Provider\ScheduleProviderInterface;
use EonX\EasySchedule\Schedule\ScheduleInterface;

final class AnotherScheduleProvider implements ScheduleProviderInterface
{
    public function schedule(ScheduleInterface $schedule): void
    {
        $schedule
            ->command('app:some-command')
            ->yearly()
            ->setTimezone('UTC');
    }
}
