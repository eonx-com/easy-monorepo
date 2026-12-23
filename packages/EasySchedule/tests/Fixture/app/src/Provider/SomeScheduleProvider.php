<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Provider;

use EonX\EasySchedule\Provider\ScheduleProviderInterface;
use EonX\EasySchedule\Schedule\ScheduleInterface;
use EonX\EasySchedule\Tests\Fixture\App\Command\SomeCommand;

final class SomeScheduleProvider implements ScheduleProviderInterface
{
    public function schedule(ScheduleInterface $schedule): void
    {
        $schedule
            ->command(SomeCommand::class, [
                '--name' => 'morning',
            ])
            ->dailyAt('08:00')
            ->setTimezone('UTC');

        $schedule
            ->command(SomeCommand::class, [
                '--name' => 'evening',
            ])
            ->dailyAt('20:30')
            ->setAllowOverlapping()
            ->setMaxLockTime(120)
            ->setTimezone('Australia/Melbourne');
    }
}
