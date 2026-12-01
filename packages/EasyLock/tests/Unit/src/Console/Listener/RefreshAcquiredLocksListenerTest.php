<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Console\Listener;

use EonX\EasyLock\Common\Registry\AcquiredLockRegistry;
use EonX\EasyLock\Console\Listener\RefreshAcquiredLocksListener;
use EonX\EasyLock\Tests\Stub\Lock\LockStub;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleSignalEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

#[RequiresPhpExtension('pcntl')]
final class RefreshAcquiredLocksListenerTest extends AbstractUnitTestCase
{
    /**
     * @see testItRefreshesLocksOnlyOnAlarmSignal
     */
    public static function provideSignalData(): iterable
    {
        // Signal numbers, because the constants do not exist when the pcntl extension is not installed
        yield 'alarm signal (SIGALRM)' => [14, 1];

        yield 'another signal (SIGTERM)' => [15, 0];
    }

    #[DataProvider('provideSignalData')]
    public function testItRefreshesLocksOnlyOnAlarmSignal(int $signal, int $expectedRefreshCallCount): void
    {
        $registry = new AcquiredLockRegistry();
        $lock = new LockStub();
        $registry->add($lock, 'some-resource');
        $event = new ConsoleSignalEvent(new Command('some-command'), new ArrayInput([]), new NullOutput(), $signal);

        (new RefreshAcquiredLocksListener($registry))($event);

        self::assertSame($expectedRefreshCallCount, $lock->getRefreshCallCount());
    }
}
