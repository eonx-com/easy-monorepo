<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel;

use EonX\EasyAsync\Laravel\Listeners\QueueWorkerStoppingListener;
use Illuminate\Queue\Events\WorkerStopping;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyAsyncServiceProviderTest extends AbstractLaravelTestCase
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
        $app = $this->getApplication($config);

        $listeners = $app->make('events')
            ->getRawListeners()[WorkerStopping::class] ?? [];

        self::assertCount($expectedListenersCount, \array_keys($listeners, QueueWorkerStoppingListener::class, true));
    }
}
