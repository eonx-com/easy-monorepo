<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel;

use EonX\EasyAsync\Bundle\Enum\ConfigServiceId;
use EonX\EasyAsync\Laravel\EasyAsyncServiceProvider;
use EonX\EasyAsync\Laravel\Listeners\QueueWorkerStoppingListener;
use EonX\EasyAsync\Laravel\Listeners\WorkerStoppingListener;
use EonX\EasyErrorHandler\Laravel\EasyErrorHandlerServiceProvider;
use EonX\EasyLogging\Bundle\Enum\BundleParam as EasyLoggingBundleParam;
use Illuminate\Queue\Events\WorkerStopping;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use Psr\Log\LoggerInterface;

final class EasyAsyncServiceProviderIntegrationTest extends AbstractQueueWorkerTestCase
{
    public function testConfigFileIsPublished(): void
    {
        $app = $this->getApp();

        $result = ServiceProvider::pathsToPublish(EasyAsyncServiceProvider::class);

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-async.php' => $app->basePath('config/easy-async.php'),
            ],
            $result
        );
    }

    public function testLogQueueWorkerStopConfigAddsOneListener(): void
    {
        $enabledListenersCount = $this->countQueueWorkerStoppingListeners(['log_queue_worker_stop' => true]);

        $disabledListenersCount = $this->countQueueWorkerStoppingListeners(['log_queue_worker_stop' => false]);

        self::assertSame(1, $enabledListenersCount - $disabledListenersCount);
    }

    public function testLogQueueWorkerStopConfigIsEnabledByDefault(): void
    {
        $this->getApp();

        self::assertTrue(\config('easy-async.log_queue_worker_stop'));
    }

    #[WithEnvironmentVariable('EASY_ASYNC_LOG_QUEUE_WORKER_STOP', 'false')]
    public function testLogQueueWorkerStopConfigIsReadFromEnvironmentVariable(): void
    {
        $this->getApp();

        self::assertFalse(\config('easy-async.log_queue_worker_stop'));
    }

    #[RunInSeparateProcess]
    public function testLoggerIsRegisteredLoggerWhenEasyLoggingIsNotInstalled(): void
    {
        self::hideClass(EasyLoggingBundleParam::class);
        $app = $this->getApp(hasEasyLogging: false);
        $logger = new Logger('some-channel', [new TestHandler()]);
        $app->instance(LoggerInterface::class, $logger);

        $result = $app->make(ConfigServiceId::Logger->value);

        self::assertSame($logger, $result);
    }

    #[RunInSeparateProcess]
    public function testWorkerStopsWhenEasyErrorHandlerIsNotInstalled(): void
    {
        self::hideClass(EasyErrorHandlerServiceProvider::class);
        $app = $this->getApp(hasEasyErrorHandler: false);

        $result = self::runWorker($app, memory: 1);

        self::assertSame(12, $result);
        self::assertFalse($app->bound(WorkerStoppingListener::class));
    }

    private function countQueueWorkerStoppingListeners(array $config): int
    {
        $listeners = $this->getApp($config)
            ->make('events')
            ->getRawListeners()[WorkerStopping::class] ?? [];

        return \count(\array_keys($listeners, QueueWorkerStoppingListener::class, true));
    }
}
