<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel\Listeners;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Exception\DoctrineManagerClosedException;
use EonX\EasyAsync\Tests\Fixture\Job\SomeJob;
use EonX\EasyAsync\Tests\Stub\Decorator\ObjectManagerDecoratorStub;
use EonX\EasyAsync\Tests\Stub\Registry\ManagerRegistryStub;
use EonX\EasyAsync\Tests\Unit\Laravel\AbstractQueueWorkerTestCase;
use Illuminate\Queue\Events\JobFailed;
use Monolog\Level;
use Monolog\LogRecord;

final class DoctrineManagersSanityCheckListenerTest extends AbstractQueueWorkerTestCase
{
    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testWorkerChecksOnlyConfiguredManagers(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        /** @var \Doctrine\ORM\EntityManagerInterface $otherManager */
        $otherManager = self::getService(ManagerRegistry::class)->getManager('other');
        $otherManager->close();
        $app = $this->getApp([
            'queue' => [
                'managers_to_check' => ['default'],
            ],
        ]);
        self::pushJobs($app, new SomeJob(), new SomeJob());

        self::runWorker($app);

        self::assertSame(0, $app->make('queue')->connection()->size());
    }

    public function testWorkerContinuesAfterFailedJobsWhenConfiguredManagerDoesNotExist(): void
    {
        self::bootKernel();
        $app = $this->getApp([
            'queue' => [
                'managers_to_check' => ['some-unknown-manager'],
            ],
        ]);
        $logHandler = self::createLogHandler($app, 'async');
        $failedJobsCount = 0;
        $app->make('events')
            ->listen(JobFailed::class, static function () use (&$failedJobsCount): void {
                $failedJobsCount++;
            });
        self::pushJobs($app, new SomeJob(), new SomeJob());

        self::runWorker($app);

        self::assertSame(2, $failedJobsCount);
        self::assertFalse($logHandler->hasInfoThatContains('Kill worker because of exception'));
    }

    public function testWorkerLogsJobWhenManagersAreChecked(): void
    {
        self::bootKernel();
        $app = $this->getApp();
        $logHandler = self::createLogHandler($app, 'async');
        self::pushJobs($app, new SomeJob());

        self::runWorker($app);

        $record = \array_find(
            $logHandler->getRecords(),
            static fn(LogRecord $record): bool => $record->message === 'Checking doctrine connection before job'
        );
        self::assertSame(Level::Info, $record?->level);
        self::assertSame(
            [
                'connection' => 'database',
                'job_id' => 1,
                'job_name' => 'Illuminate\Queue\CallQueuedHandler@call',
            ],
            $record->context
        );
    }

    public function testWorkerLogsWarningForUnsupportedManager(): void
    {
        self::bootKernel();
        $app = $this->getApp();
        $app->instance(ManagerRegistry::class, new ManagerRegistryStub([
            'some-manager' => new ObjectManagerDecoratorStub(self::getEntityManager()),
        ]));
        $logHandler = self::createLogHandler($app, 'async');
        self::pushJobs($app, new SomeJob());

        self::runWorker($app);

        self::assertTrue($logHandler->hasWarning(\sprintf(
            'Type "%s" for manager "some-manager" not supported by sanity checker',
            ObjectManagerDecoratorStub::class
        )));
    }

    public function testWorkerStopsAndKeepsJobsWhenManagerIsClosed(): void
    {
        self::bootKernel();
        self::getService(EntityManagerInterface::class)->close();
        $app = $this->getApp();
        $logHandler = self::createLogHandler($app, 'async');
        self::pushJobs($app, new SomeJob(), new SomeJob());

        self::runWorker($app, maxTries: 2);

        self::assertSame(2, $app->make('queue')->connection()->size());
        self::assertTrue($logHandler->hasInfo(
            \sprintf('Kill worker because of exception "%s"', DoctrineManagerClosedException::class)
        ));
        self::assertFalse($logHandler->hasInfoThatContains('Clearing doctrine managers before job'));
    }
}
