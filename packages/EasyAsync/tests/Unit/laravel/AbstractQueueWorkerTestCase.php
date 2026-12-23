<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Laravel\EasyAsyncServiceProvider;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyErrorHandler\Laravel\EasyErrorHandlerServiceProvider;
use EonX\EasyLogging\Factory\LoggerFactoryInterface;
use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Queue\Queue;
use Illuminate\Queue\QueueServiceProvider;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\TranslationServiceProvider;
use Monolog\Handler\NullHandler;
use Monolog\Handler\TestHandler;

abstract class AbstractQueueWorkerTestCase extends AbstractUnitTestCase
{
    protected ?Application $app = null;

    protected function tearDown(): void
    {
        $this->app?->flush();
        $this->app = null;
        Application::setInstance();
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Queue::createPayloadUsing(null);

        parent::tearDown();
    }

    protected static function createLogHandler(Application $app, string $channel): TestHandler
    {
        $logHandler = new TestHandler();
        /** @var \Monolog\Logger $logger */
        $logger = $app->make(LoggerFactoryInterface::class)
            ->create($channel);
        $logger->pushHandler($logHandler);

        return $logHandler;
    }

    protected static function pushJobs(Application $app, object ...$jobs): void
    {
        foreach ($jobs as $job) {
            $app->make('queue')
                ->connection()
                ->push($job);
        }
    }

    protected static function runWorker(Application $app, ?int $maxTries = null, ?int $memory = null): int
    {
        $worker = $app->make('queue.worker');
        $worker->setCache($app->make('cache.store'));

        return $worker->daemon('database', 'default', new WorkerOptions(
            memory: $memory ?? 1024,
            sleep: 0,
            maxTries: $maxTries ?? 1,
            force: true,
            stopWhenEmpty: true
        ));
    }

    protected function getApp(
        ?array $config = null,
        ?bool $hasEasyErrorHandler = null,
        ?bool $hasEasyLogging = null,
    ): Application {
        $this->app = new Application(__DIR__);
        $this->app->instance('config', new Repository([
            'app' => [
                'fallback_locale' => 'en',
                'locale' => 'en',
            ],
            'cache' => [
                'default' => 'array',
                'stores' => [
                    'array' => [
                        'driver' => 'array',
                    ],
                ],
            ],
            'database' => [
                'connections' => [
                    'sqlite' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                ],
                'default' => 'sqlite',
            ],
            'easy-async' => $config ?? [],
            'easy-error-handler' => [
                'bugsnag' => [
                    'enabled' => false,
                ],
            ],
            'easy-logging' => [
                'sensitive_data_sanitizer' => [
                    'enabled' => false,
                ],
                'stream_handler' => false,
            ],
            'logging' => [
                'channels' => [
                    'null' => [
                        'driver' => 'monolog',
                        'handler' => NullHandler::class,
                    ],
                ],
                'default' => 'null',
            ],
            'queue' => [
                'connections' => [
                    'database' => [
                        'driver' => 'database',
                        'queue' => 'default',
                        'retry_after' => 90,
                        'table' => 'jobs',
                    ],
                ],
                'default' => 'database',
            ],
        ]));
        $this->app->singleton(ExceptionHandler::class, Handler::class);
        Facade::setFacadeApplication($this->app);

        $providers = [
            BusServiceProvider::class,
            CacheServiceProvider::class,
            DatabaseServiceProvider::class,
            FilesystemServiceProvider::class,
            QueueServiceProvider::class,
            TranslationServiceProvider::class,
            EasyAsyncServiceProvider::class,
        ];

        if ($hasEasyLogging ?? true) {
            $providers[] = EasyLoggingServiceProvider::class;
        }

        if ($hasEasyErrorHandler ?? true) {
            $providers[] = EasyErrorHandlerServiceProvider::class;
        }

        foreach ($providers as $provider) {
            $this->app->register($provider);
        }

        $this->app->instance(ManagerRegistry::class, self::getService(ManagerRegistry::class));
        $this->app->boot();
        $this->app->make('db')
            ->connection()
            ->getSchemaBuilder()
            ->create('jobs', static function (Blueprint $table): void {
                $table->id();
                $table->string('queue');
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')
                    ->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });

        return $this->app;
    }
}
