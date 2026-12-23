<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application\Runner;

use Doctrine\DBAL\Connection;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasySchedule\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySchedule\Tests\Fixture\App\Command\FailingCommand;
use EonX\EasySchedule\Tests\Fixture\App\Command\SomeCommand;
use EonX\EasySchedule\Tests\Fixture\App\Listener\ExecutedEntryListener;
use EonX\EasyTest\Common\Trait\ExceptionTrait;
use RuntimeException;

final class ScheduleRunnerTest extends AbstractApplicationTestCase
{
    use ExceptionTrait;

    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel();
    }

    public function testRunSucceedsAndDispatchesEventForEveryCommand(): void
    {
        $firstEntry = self::getSchedule()->command(SomeCommand::class);
        $secondEntry = self::getSchedule()->command(SomeCommand::class);

        self::runSchedule();

        self::assertSame([$firstEntry, $secondEntry], self::getService(ExecutedEntryListener::class)->getEntries());
    }

    public function testRunSucceedsAndExecutesCallbacksAroundCommand(): void
    {
        $command = self::getService(SomeCommand::class);
        $executedNames = [];
        self::getSchedule()
            ->command(SomeCommand::class, [
                '--name' => 'some-name',
            ])
            ->before(static function () use ($command, &$executedNames): void {
                $executedNames['before'] = $command->getExecutedNames();
            })
            ->then(static function () use ($command, &$executedNames): void {
                $executedNames['then'] = $command->getExecutedNames();
            });

        self::runSchedule();

        self::assertSame([
            'before' => [],
            'then' => ['some-name'],
        ], $executedNames);
    }

    public function testRunSucceedsAndExecutesEveryCallbackInOrder(): void
    {
        $executedCallbacks = [];
        self::getSchedule()
            ->command(SomeCommand::class)
            ->before(static function () use (&$executedCallbacks): void {
                $executedCallbacks[] = 'before-1';
            })
            ->before(static function () use (&$executedCallbacks): void {
                $executedCallbacks[] = 'before-2';
            })
            ->then(static function () use (&$executedCallbacks): void {
                $executedCallbacks[] = 'then-1';
            })
            ->then(static function () use (&$executedCallbacks): void {
                $executedCallbacks[] = 'then-2';
            });

        self::runSchedule();

        self::assertSame(['before-1', 'before-2', 'then-1', 'then-2'], $executedCallbacks);
    }

    public function testRunSucceedsAndExecutesNextCommandWhenCommandFails(): void
    {
        self::getSchedule()->command(FailingCommand::class);
        self::getSchedule()->command(SomeCommand::class, [
            '--name' => 'next',
        ]);
        $application = self::createConsoleApplication();

        self::runSchedule($application);

        self::assertSame(['Command failed.'], $application->getThrowableMessages());
        self::assertSame(['next'], self::getService(SomeCommand::class)->getExecutedNames());
    }

    public function testRunSucceedsAndExecutesNextCommandWhenCommandIsSkipped(): void
    {
        self::getSchedule()
            ->command(FailingCommand::class)
            ->when(false);
        $lockedEntry = self::getSchedule()
            ->command(FailingCommand::class);
        $lock = self::getService(LockerInterface::class)->createLock($lockedEntry->getLockResource());
        $lock->acquire();
        self::getSchedule()
            ->command(SomeCommand::class, [
                '--name' => 'next',
            ]);

        self::runSchedule();

        self::assertSame(['next'], self::getService(SomeCommand::class)->getExecutedNames());
    }

    public function testRunSucceedsAndExecutesOnlyDueCommands(): void
    {
        self::getSchedule()
            ->command(SomeCommand::class, [
                '--name' => 'due',
            ])
            ->at('12:00')
            ->setTimezone('UTC');
        self::getSchedule()
            ->command(SomeCommand::class, [
                '--name' => 'not-due',
            ])
            ->at('12:01')
            ->setTimezone('UTC');

        $output = self::runSchedule();

        self::assertSame("Running scheduled command: 'app:some-command' --name=due\n", $output);
        self::assertSame(['due'], self::getService(SomeCommand::class)->getExecutedNames());
    }

    public function testRunSucceedsAndHoldsLockOnlyWhileCommandRuns(): void
    {
        $locker = self::getService(LockerInterface::class);
        $entry = self::getSchedule()->command(SomeCommand::class);
        $acquiredWhileRunning = null;
        $entry->before(static function () use ($entry, $locker, &$acquiredWhileRunning): void {
            $acquiredWhileRunning = $locker->createLock($entry->getLockResource())
                ->acquire();
        });

        self::runSchedule();

        self::assertFalse($acquiredWhileRunning);
        self::assertTrue($locker->createLock($entry->getLockResource())->acquire());
    }

    public function testRunSucceedsAndRendersCallbackException(): void
    {
        self::getSchedule()
            ->command(SomeCommand::class)
            ->then(static function (): never {
                throw new RuntimeException('Callback failed.');
            });
        $application = self::createConsoleApplication();

        self::runSchedule($application);

        self::assertSame(['Callback failed.'], $application->getThrowableMessages());
    }

    public function testRunSucceedsAndSkipsCommandWhenFiltersDoNotPass(): void
    {
        self::getSchedule()
            ->command(SomeCommand::class)
            ->when(false);

        $output = self::runSchedule();

        self::assertSame("No scheduled commands are ready to run.\n", $output);
        self::assertSame([], self::getService(SomeCommand::class)->getExecutedNames());
    }

    public function testRunSucceedsAndSkipsCommandWhenItIsLocked(): void
    {
        $entry = self::getSchedule()->command(SomeCommand::class);
        $lock = self::getService(LockerInterface::class)->createLock($entry->getLockResource());
        $lock->acquire();

        $output = self::runSchedule();

        self::assertSame(
            "Running scheduled command: 'app:some-command'\n"
            . "Abort execution of \"'app:some-command'\" to prevent overlapping\n",
            $output
        );
        self::assertSame([], self::getService(SomeCommand::class)->getExecutedNames());
        self::assertSame([], self::getService(ExecutedEntryListener::class)->getEntries());
        self::assertTrue($lock->isAcquired());
    }

    public function testRunSucceedsAndUsesMaxLockTimeOfEntry(): void
    {
        $connection = self::getService(Connection::class);
        $lockExpiration = null;
        self::getSchedule()
            ->command(SomeCommand::class)
            ->setMaxLockTime(3600)
            ->before(static function () use ($connection, &$lockExpiration): void {
                $lockExpiration = $connection->fetchOne('SELECT key_expiration FROM lock_keys');
            });

        self::runSchedule();

        self::assertEqualsWithDelta(\time() + 3600, $lockExpiration, 60);
    }

    public function testRunSucceedsWhenCommandIsLockedAndAllowsOverlapping(): void
    {
        $entry = self::getSchedule()
            ->command(SomeCommand::class, [
                '--name' => 'some-name',
            ])
            ->setAllowOverlapping();
        $lock = self::getService(LockerInterface::class)->createLock($entry->getLockResource());
        $lock->acquire();

        self::runSchedule();

        self::assertSame(['some-name'], self::getService(SomeCommand::class)->getExecutedNames());
        self::assertTrue($lock->isAcquired());
    }

    public function testRunThrowsExceptionAndReleasesLockWhenApplicationDoesNotCatchExceptions(): void
    {
        $entry = self::getSchedule()->command(FailingCommand::class);
        $application = self::createConsoleApplication();
        $application->setCatchExceptions(false);

        $this->safeCall(static fn(): string => self::runSchedule($application));

        $this->assertThrownException(RuntimeException::class, expectedMessage: 'Command failed.');
        self::assertSame([$entry], self::getService(ExecutedEntryListener::class)->getEntries());
        self::assertTrue(
            self::getService(LockerInterface::class)->createLock($entry->getLockResource())->acquire()
        );
    }
}
