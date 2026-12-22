<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel;

use EonX\EasyAsync\Laravel\EasyAsyncServiceProvider;
use EonX\EasyAsync\Laravel\Listeners\QueueWorkerStoppingListener;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Illuminate\Queue\Events\WorkerStopping;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyAsyncServiceProviderTest extends AbstractUnitTestCase
{
    /**
     * @see testQueueWorkerStoppingListenerFollowsLogQueueWorkerStopConfig
     */
    public static function provideLogQueueWorkerStopData(): iterable
    {
        yield 'Enabled by default' => [[], 1];

        yield 'Enabled' => [['easy-async.log_queue_worker_stop' => true], 1];

        yield 'Disabled' => [['easy-async.log_queue_worker_stop' => false], 0];
    }

    #[DataProvider('provideLogQueueWorkerStopData')]
    public function testQueueWorkerStoppingListenerFollowsLogQueueWorkerStopConfig(
        array $config,
        int $expectedListenersCount,
    ): void {
        $app = new Application(__DIR__);
        $app->instance('config', new ConfigRepository());
        \config($config);
        $app->register(EasyAsyncServiceProvider::class);

        $app->boot();

        $listeners = $app->make('events')
            ->getRawListeners()[WorkerStopping::class] ?? [];
        self::assertSame(
            $expectedListenersCount,
            \count(\array_keys($listeners, QueueWorkerStoppingListener::class, true))
        );
    }
}
