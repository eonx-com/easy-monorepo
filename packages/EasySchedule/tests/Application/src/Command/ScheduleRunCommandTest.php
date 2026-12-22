<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application\Command;

use EonX\EasySchedule\Command\ScheduleRunCommand;
use EonX\EasySchedule\Tests\Application\AbstractApplicationTestCase;
use RuntimeException;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

final class ScheduleRunCommandTest extends AbstractApplicationTestCase
{
    public function testRunFailsWhenApplicationIsNotSet(): void
    {
        self::bootKernel();
        $command = self::getService(ScheduleRunCommand::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Application is not set.');

        $command->run(new ArrayInput([]), new NullOutput());
    }

    public function testRunSucceedsWhenNoCommandIsDue(): void
    {
        self::bootKernel();

        $output = self::runSchedule();

        self::assertSame("No scheduled commands are ready to run.\n", $output);
    }
}
