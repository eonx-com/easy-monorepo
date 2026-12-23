<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel\Listeners;

use EonX\EasyAsync\Laravel\Exceptions\WorkerStoppingException;
use EonX\EasyAsync\Tests\Unit\Laravel\AbstractQueueWorkerTestCase;
use Illuminate\Queue\Worker;
use PHPUnit\Framework\Attributes\DataProvider;

final class WorkerStoppingListenerTest extends AbstractQueueWorkerTestCase
{
    protected function tearDown(): void
    {
        Worker::$memoryExceededExitCode = null;

        parent::tearDown();
    }

    /**
     * @see testWorkerStopIsReported
     */
    public static function provideReportedWorkerStopData(): iterable
    {
        yield 'Status with memory reason' => [
            'memoryExceededExitCode' => null,
            'expectedMessage' => 'Worker stopping with status "12" (Memory exceeded)',
        ];

        yield 'Status with timeout reason' => [
            'memoryExceededExitCode' => 1,
            'expectedMessage' => 'Worker stopping with status "1" (Timeout)',
        ];

        yield 'Status without reason' => [
            'memoryExceededExitCode' => 99,
            'expectedMessage' => 'Worker stopping with status "99"',
        ];
    }

    public function testWorkerStopIsNotReportedWhenIntegrationIsDisabled(): void
    {
        self::bootKernel();
        $app = $this->getApp([
            'easy_error_handler_worker_stopping_enabled' => false,
        ]);
        $logHandler = self::createLogHandler($app, 'app');

        self::runWorker($app, memory: 1);

        self::assertSame([], $logHandler->getRecords());
    }

    public function testWorkerStopIsNotReportedWithZeroStatus(): void
    {
        self::bootKernel();
        $app = $this->getApp();
        $logHandler = self::createLogHandler($app, 'app');

        self::runWorker($app);

        self::assertSame([], $logHandler->getRecords());
    }

    #[DataProvider('provideReportedWorkerStopData')]
    public function testWorkerStopIsReported(?int $memoryExceededExitCode, string $expectedMessage): void
    {
        Worker::$memoryExceededExitCode = $memoryExceededExitCode;
        self::bootKernel();
        $app = $this->getApp();
        $logHandler = self::createLogHandler($app, 'app');

        self::runWorker($app, memory: 1);

        $record = $logHandler->getRecords()[0] ?? null;
        self::assertSame($expectedMessage, $record?->message);
        $exceptionContext = $record->context['exception'] ?? null;
        self::assertIsArray($exceptionContext);
        self::assertSame(WorkerStoppingException::class, $exceptionContext['class'] ?? null);
    }
}
