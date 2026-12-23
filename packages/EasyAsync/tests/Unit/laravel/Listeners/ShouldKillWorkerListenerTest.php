<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel\Listeners;

use EonX\EasyAsync\Doctrine\Exception\DoctrineConnectionNotOkException;
use EonX\EasyAsync\Tests\Fixture\Job\SomeFailingJob;
use EonX\EasyAsync\Tests\Fixture\Job\SomeJob;
use EonX\EasyAsync\Tests\Unit\Laravel\AbstractQueueWorkerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class ShouldKillWorkerListenerTest extends AbstractQueueWorkerTestCase
{
    /**
     * @see testWorkerAfterFailedJob
     */
    public static function provideFailedJobData(): iterable
    {
        yield 'Worker stops after should kill worker exception' => [
            'throwableClass' => DoctrineConnectionNotOkException::class,
            'remainingJobsCount' => 1,
        ];

        yield 'Worker continues after other exception' => [
            'throwableClass' => RuntimeException::class,
            'remainingJobsCount' => 0,
        ];
    }

    /**
     * @param class-string<\Throwable> $throwableClass
     */
    #[DataProvider('provideFailedJobData')]
    public function testWorkerAfterFailedJob(string $throwableClass, int $remainingJobsCount): void
    {
        self::bootKernel();
        $app = $this->getApp();
        self::pushJobs($app, new SomeFailingJob($throwableClass), new SomeJob());

        self::runWorker($app);

        self::assertSame($remainingJobsCount, $app->make('queue')->connection()->size());
    }
}
