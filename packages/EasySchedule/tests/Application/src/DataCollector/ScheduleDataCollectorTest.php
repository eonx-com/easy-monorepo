<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application\DataCollector;

use EonX\EasySchedule\DataCollector\ScheduleDataCollector;
use EonX\EasySchedule\Entry\ScheduleEntryInterface;
use EonX\EasySchedule\Schedule\TraceableScheduleInterface;
use EonX\EasySchedule\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySchedule\Tests\Fixture\App\Provider\AnotherScheduleProvider;
use EonX\EasySchedule\Tests\Fixture\App\Provider\SomeScheduleProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ScheduleDataCollectorTest extends AbstractApplicationTestCase
{
    public function testCollectSucceeds(): void
    {
        self::bootKernel([
            'debug' => true,
        ]);
        $lockResources = \array_map(
            static fn(ScheduleEntryInterface $entry): string => $entry->getLockResource(),
            \array_merge(...\array_values(self::getService(TraceableScheduleInterface::class)->getEntries()))
        );
        $providerDir = \dirname(__DIR__, 3) . '/Fixture/app/src/Provider';
        $anotherProvider = [
            'class' => AnotherScheduleProvider::class,
            'entries_count' => 1,
            'file' => $providerDir . '/AnotherScheduleProvider.php',
        ];
        $someProvider = [
            'class' => SomeScheduleProvider::class,
            'entries_count' => 2,
            'file' => $providerDir . '/SomeScheduleProvider.php',
        ];

        $collector = self::collectAndReload();

        self::assertSame([
            AnotherScheduleProvider::class => $anotherProvider,
            SomeScheduleProvider::class => $someProvider,
        ], $collector->getProviders());
        self::assertSame([
            [
                'allowsOverlapping' => false,
                'cronExpression' => '0 0 1 1 *',
                'description' => "'app:some-command'",
                'lockResource' => $lockResources[0],
                'maxLockTime' => 60.0,
                'provider' => $anotherProvider,
                'timezone' => 'UTC',
            ],
            [
                'allowsOverlapping' => false,
                'cronExpression' => '0 8 * * *',
                'description' => "'app:some-command' --name=morning",
                'lockResource' => $lockResources[1],
                'maxLockTime' => 60.0,
                'provider' => $someProvider,
                'timezone' => 'UTC',
            ],
            [
                'allowsOverlapping' => true,
                'cronExpression' => '30 20 * * *',
                'description' => "'app:some-command' --name=evening",
                'lockResource' => $lockResources[2],
                'maxLockTime' => 120.0,
                'provider' => $someProvider,
                'timezone' => 'Australia/Melbourne',
            ],
        ], $collector->getEntries());
    }

    public function testCollectSucceedsWithoutDataWhenDebugIsDisabled(): void
    {
        self::bootKernel([
            'debug' => false,
        ]);

        $collector = self::collectAndReload();

        self::assertSame([], $collector->getEntries());
        self::assertSame([], $collector->getProviders());
    }

    private static function collectAndReload(): ScheduleDataCollector
    {
        /** @var \Symfony\Component\HttpKernel\Profiler\Profiler $profiler */
        $profiler = self::getService('profiler');
        /** @var \Symfony\Component\HttpKernel\Profiler\Profile $profile */
        $profile = $profiler->collect(new Request(), new Response());
        $profiler->saveProfile($profile);
        /** @var \Symfony\Component\HttpKernel\Profiler\Profile $reloadedProfile */
        $reloadedProfile = $profiler->loadProfile($profile->getToken());
        /** @var \EonX\EasySchedule\DataCollector\ScheduleDataCollector $collector */
        $collector = $reloadedProfile->getCollector(ScheduleDataCollector::class);

        return $collector;
    }
}
