<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application\Schedule;

use EonX\EasySchedule\Entry\ScheduleEntryInterface;
use EonX\EasySchedule\Provider\ScheduleProviderInterface;
use EonX\EasySchedule\Schedule\TraceableScheduleInterface;
use EonX\EasySchedule\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySchedule\Tests\Fixture\App\Provider\AnotherScheduleProvider;
use EonX\EasySchedule\Tests\Fixture\App\Provider\SomeScheduleProvider;

final class TraceableScheduleTest extends AbstractApplicationTestCase
{
    public function testItTracesProvidersAndTheirEntries(): void
    {
        self::bootKernel([
            'debug' => true,
        ]);
        $schedule = self::getSchedule();
        self::assertInstanceOf(TraceableScheduleInterface::class, $schedule);

        $providers = $schedule->getProviders();
        $entries = $schedule->getEntries();

        self::assertSame(
            [AnotherScheduleProvider::class, SomeScheduleProvider::class],
            \array_map(static fn(ScheduleProviderInterface $provider): string => $provider::class, $providers)
        );
        self::assertSame([
            AnotherScheduleProvider::class => ["'app:some-command'"],
            SomeScheduleProvider::class => [
                "'app:some-command' --name=morning",
                "'app:some-command' --name=evening",
            ],
        ], \array_map(
            static fn(array $providerEntries): array => \array_map(
                static fn(ScheduleEntryInterface $entry): string => $entry->getDescription(),
                $providerEntries
            ),
            $entries
        ));
    }
}
