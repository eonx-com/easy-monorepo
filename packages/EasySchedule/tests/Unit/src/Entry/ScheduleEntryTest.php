<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Unit\Entry;

use Carbon\Carbon;
use DateTimeZone;
use EonX\EasySchedule\Entry\ScheduleEntry;
use EonX\EasySchedule\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ScheduleEntryTest extends AbstractUnitTestCase
{
    private ScheduleEntry $entry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entry = new ScheduleEntry('command:foo', [
            '--foo' => 'bar',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @see testBetween
     */
    public static function provideBetweenData(): iterable
    {
        yield 'inside' => ['22:00', '23:30', true];
        yield 'equal to start' => ['23:00', '23:30', true];
        yield 'equal to end' => ['22:00', '23:00', true];
        yield 'before start' => ['23:01', '23:30', false];
        yield 'after end' => ['22:00', '22:59', false];
        yield 'inside in UTC only' => ['11:30', '12:30', false];
    }

    /**
     * @see testFiltersPass
     */
    public static function provideFiltersPassData(): iterable
    {
        yield 'False because at least one filter false' => [[false], [false], false];

        yield 'False because at least one reject true' => [[true], [true], false];

        yield 'False because first of two filters false' => [[false, true], [], false];

        yield 'False because second filter false' => [[true, false], [], false];

        yield 'False because first of two rejects true' => [[], [true, false], false];

        yield 'False because second reject true' => [[], [false, true], false];

        yield 'true because no filter false and no reject true' => [
            [true],
            [
                fn(): bool => false,
            ],
            true,
        ];
    }

    /**
     * @see testIsDueUsesTimezone
     */
    public static function provideIsDueData(): iterable
    {
        yield 'due in entry timezone' => ['23:00', true];
        yield 'due in UTC only' => ['12:00', false];
    }

    /**
     * @see testNoArgsMethods
     */
    public static function provideNoArgsMethodsData(): iterable
    {
        yield ['0 0 1 * *', 'monthly'];
        yield ['0 0 * * 0', 'weekly'];
        yield ['* * * * 0,6', 'weekends'];
        yield ['0 15 * * *', 'at', ['15:00']];
        yield ['0 0 * * *', 'daily'];
        yield ['*/5 * * * *', 'everyFiveMinutes'];
        yield ['* * * * *', 'everyMinute'];
        yield ['* * * * 5', 'fridays'];
        yield ['* * * * 1', 'mondays'];
        yield ['* * * * 6', 'saturdays'];
        yield ['* * * * 0', 'sundays'];
        yield ['* * * * 4', 'thursdays'];
        yield ['* * * * 2', 'tuesdays'];
        yield ['* * * * 3', 'wednesdays'];
        yield ['* * * * 1-5', 'weekdays'];
        yield ['0 15 4 * *', 'monthlyOn', [4, '15:00']];
        yield ['15 15 4 * *', 'monthlyOn', [4, '15:15']];
        yield ['37 * * * *', 'hourlyAt', [37]];
        yield ['15,30,45 * * * *', 'hourlyAt', [[15, 30, 45]]];
        yield ['0 0 1 1-12/3 *', 'quarterly'];
        yield ['0 3,15 * * *', 'twiceDaily', [3, 15]];
        yield ['0 0 1,16 * *', 'twiceMonthly', [1, 16]];
        yield ['0 15 * * 1', 'weeklyOn', [1, '15:00']];
        yield ['0 0 1 1 *', 'yearly'];
        yield ['*/15 * * * *', 'everyFifteenMinutes'];
        yield ['*/10 * * * *', 'everyTenMinutes'];
        yield ['0,30 * * * *', 'everyThirtyMinutes'];
        yield ['5 4 * * 1', 'cron', ['5 4 * * 1']];
        yield ['* * * * 1,3', 'days', [[1, 3]]];
        yield ['0 0 1 * *', 'monthlyOn'];
        yield ['0 1,13 * * *', 'twiceDaily'];
        yield ['0 0 5,20 * *', 'twiceMonthly', [5, 20]];
        yield ['0 0 1,16 * *', 'twiceMonthly'];
        yield ['0 0 * * 3', 'weeklyOn', [3]];
    }

    /**
     * @see testUnlessBetween
     */
    public static function provideUnlessBetweenData(): iterable
    {
        yield 'inside' => ['22:00', '23:30', false];
        yield 'equal to start' => ['23:00', '23:30', false];
        yield 'equal to end' => ['22:00', '23:00', false];
        yield 'before start' => ['23:01', '23:30', true];
        yield 'after end' => ['22:00', '22:59', true];
        yield 'inside in UTC only' => ['11:30', '12:30', true];
    }

    public function testAllowsOverlapping(): void
    {
        self::assertFalse($this->entry->allowsOverlapping());
        self::assertTrue($this->entry->setAllowOverlapping()->allowsOverlapping());
        self::assertFalse($this->entry->setAllowOverlapping(false)->allowsOverlapping());
    }

    #[DataProvider('provideBetweenData')]
    public function testBetween(string $startTime, string $endTime, bool $expected): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 12:00:00', 'UTC'));
        $entry = new ScheduleEntry('command:foo')
            ->between($startTime, $endTime)
            ->setTimezone('Australia/Melbourne');

        self::assertSame($expected, $entry->filtersPass());
    }

    #[DataProvider('provideFiltersPassData')]
    public function testFiltersPass(array $filters, array $rejects, bool $expected): void
    {
        $entry = new ScheduleEntry('command:foo', [
            '--foo' => 'bar',
        ]);

        foreach ($rejects as $reject) {
            $entry->skip($reject);
        }
        foreach ($filters as $filter) {
            $entry->when($filter);
        }

        self::assertSame($expected, $entry->filtersPass());
    }

    public function testGetDescription(): void
    {
        self::assertSame("'command:foo' --foo=bar", $this->entry->getDescription());
    }

    public function testGetLockResource(): void
    {
        $resource = \sprintf('sf-schedule-%s', \sha1($this->entry->getCronExpression() . 'command:foo'));

        self::assertSame($resource, $this->entry->getLockResource());
    }

    #[DataProvider('provideIsDueData')]
    public function testIsDueUsesTimezone(string $time, bool $expected): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 12:00:00', 'UTC'));
        $entry = new ScheduleEntry('command:foo')
            ->at($time)
            ->setTimezone('Australia/Melbourne');

        self::assertSame($expected, $entry->isDue());
    }

    public function testMaxLockTime(): void
    {
        self::assertSame(60.0, $this->entry->getMaxLockTime());
        self::assertSame(30.0, $this->entry->setMaxLockTime(30.0)->getMaxLockTime());
    }

    #[DataProvider('provideNoArgsMethodsData')]
    public function testNoArgsMethods(string $expression, string $method, ?array $params = null): void
    {
        $entry = new ScheduleEntry('command:foo', [
            '--foo' => 'bar',
        ]);

        // Ok this is for coverage only, please don't judge me
        $entry->before(function (): void {})
            ->then(function (): void {});

        $params ? $entry->{$method}(...$params) : $entry->{$method}();

        self::assertSame($expression, $entry->getCronExpression());
    }

    public function testTimezone(): void
    {
        $timezone = new DateTimeZone('Australia/Melbourne');

        self::assertSame('UTC', $this->entry->setTimezone('utc')->getTimezone());
        self::assertSame('Australia/Melbourne', $this->entry->setTimezone($timezone)->getTimezone());
    }

    #[DataProvider('provideUnlessBetweenData')]
    public function testUnlessBetween(string $startTime, string $endTime, bool $expected): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 12:00:00', 'UTC'));
        $entry = new ScheduleEntry('command:foo')
            ->unlessBetween($startTime, $endTime)
            ->setTimezone('Australia/Melbourne');

        self::assertSame($expected, $entry->filtersPass());
    }

    public function testWeekdaysDaily(): void
    {
        self::assertSame('0 0 * * 1-5', $this->entry->weekdays()->daily()->getCronExpression());
    }

    public function testWeekdaysHourly(): void
    {
        self::assertSame('0 * * * 1-5', $this->entry->weekdays()->hourly()->getCronExpression());
        // @phpstan-ignore-next-line Make fake assert to mark test as used assertion
        self::assertIsBool($this->entry->isDue());
    }
}
