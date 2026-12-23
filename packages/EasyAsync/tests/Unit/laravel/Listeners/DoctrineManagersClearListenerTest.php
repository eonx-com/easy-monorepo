<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel\Listeners;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Tests\Fixture\App\Entity\SomeEntity;
use EonX\EasyAsync\Tests\Fixture\Job\CountManagedEntitiesJob;
use EonX\EasyAsync\Tests\Fixture\Job\SomeJob;
use EonX\EasyAsync\Tests\Unit\Laravel\AbstractQueueWorkerTestCase;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;

final class DoctrineManagersClearListenerTest extends AbstractQueueWorkerTestCase
{
    /**
     * @see testWorkerClearsManagersBeforeJob
     */
    public static function provideManagersToClearData(): iterable
    {
        yield 'All managers by default' => [
            'config' => [],
            'expectedManagedEntitiesCounts' => [
                'default' => 0,
                'other' => 0,
            ],
        ];

        yield 'Only configured managers' => [
            'config' => [
                'queue' => [
                    'managers_to_clear' => ['other'],
                ],
            ],
            'expectedManagedEntitiesCounts' => [
                'default' => 1,
                'other' => 0,
            ],
        ];
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    #[DataProvider('provideManagersToClearData')]
    public function testWorkerClearsManagersBeforeJob(array $config, array $expectedManagedEntitiesCounts): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $registry = self::getService(ManagerRegistry::class);
        $registry->getManager('default')
            ->persist(new SomeEntity());
        $registry->getManager('other')
            ->persist(new SomeEntity());
        $app = $this->getApp($config);
        self::pushJobs($app, new CountManagedEntitiesJob());

        self::runWorker($app);

        self::assertSame($expectedManagedEntitiesCounts, $app->make('cache.store')->get('managed_entities_counts'));
    }

    public function testWorkerLogsJobWhenManagersAreCleared(): void
    {
        self::bootKernel();
        $app = $this->getApp();
        $logHandler = self::createLogHandler($app, 'async');
        self::pushJobs($app, new SomeJob());

        self::runWorker($app);

        $record = \array_find(
            $logHandler->getRecords(),
            static fn(LogRecord $record): bool => $record->message === 'Clearing doctrine managers before job'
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
}
