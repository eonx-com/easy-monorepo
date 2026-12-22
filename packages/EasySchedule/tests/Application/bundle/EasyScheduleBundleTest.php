<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application\Bundle;

use Carbon\Carbon;
use EonX\EasySchedule\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySchedule\Tests\Fixture\App\Command\SomeCommand;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

final class EasyScheduleBundleTest extends AbstractApplicationTestCase
{
    #[TestWith([false], 'debug disabled')]
    #[TestWith([true], 'debug enabled')]
    public function testItAddsEntriesFromScheduleProviders(bool $debug): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-05 08:00:00', 'UTC'));
        self::bootKernel([
            'debug' => $debug,
        ]);

        self::runSchedule();

        self::assertSame(['morning'], self::getService(SomeCommand::class)->getExecutedNames());
    }

    public function testItFailsWhenClearEntityManagerOptionIsNotBoolean(): void
    {
        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage(
            'Invalid type for path "easy_schedule.clear_entity_manager_on_command_execution".'
        );

        self::bootKernel([
            'environment' => 'test_invalid_config',
        ]);
    }
}
