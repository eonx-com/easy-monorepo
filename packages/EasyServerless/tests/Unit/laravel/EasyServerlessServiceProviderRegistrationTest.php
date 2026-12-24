<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Laravel;

use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\Sqs\SqsClient;
use Bref\Context\Context;
use EonX\EasyPagination\Laravel\EasyPaginationServiceProvider;
use EonX\EasyPagination\Pagination\Pagination;
use EonX\EasyPagination\Pagination\PaginationInterface;
use EonX\EasyPagination\Provider\PaginationProviderInterface;
use EonX\EasyServerless\AppMetric\Client\AppMetricClientInterface;
use EonX\EasyServerless\AppMetric\ValueObject\AppMetric;
use EonX\EasyServerless\Bundle\Enum\ConfigServiceId;
use EonX\EasyServerless\Bundle\Enum\ConfigTag;
use EonX\EasyServerless\Laravel\EasyServerlessServiceProvider;
use EonX\EasyServerless\Laravel\Jobs\SqsQueueJob;
use EonX\EasyServerless\Laravel\SqsHandlers\SqsHandler;
use EonX\EasyServerless\Tests\Fixture\App\Checker\SomeHealthChecker;
use EonX\EasyServerless\Tests\Fixture\App\Checker\SomeStateChecker;
use EonX\EasyServerless\Tests\Fixture\App\Resetter\SomeResetter;
use EonX\EasyServerless\Tests\Stub\Connector\SqsConnectorStub;
use EonX\EasyServerless\Tests\Stub\JobHandler\JobHandlerStub;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class EasyServerlessServiceProviderRegistrationTest extends AbstractLaravelTestCase
{
    /**
     * @var \Aws\CommandInterface[]
     */
    private array $sqsCommands = [];

    protected function setUp(): void
    {
        parent::setUp();

        JobHandlerStub::reset();
    }

    protected function tearDown(): void
    {
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);

        parent::tearDown();
    }

    public function testAppMetricClientIsNotRegisteredWhenAppMetricIsDisabled(): void
    {
        $app = $this->registerProvider([
            'easy-serverless' => [
                'app_metric' => [
                    'enabled' => false,
                ],
            ],
        ]);

        self::assertFalse($app->bound(AppMetricClientInterface::class));
    }

    public function testAppMetricClientUsesConfiguredNamespace(): void
    {
        $testHandler = new TestHandler();
        $app = $this->registerProvider([
            'easy-serverless' => [
                'app_metric' => [
                    'enabled' => true,
                    'namespace' => 'some-namespace',
                ],
            ],
        ]);
        $app->instance(ConfigServiceId::AppMetricLogger->value, new Logger('app', [$testHandler]));

        $app->make(AppMetricClientInterface::class)
            ->sendMetric(AppMetric::create('some-metric'));

        self::assertTrue($testHandler->hasDebug('[appMetric][some-namespace_some-metric]'));
    }

    public function testConfigFileIsPublished(): void
    {
        $app = $this->registerProvider();

        $paths = ServiceProvider::pathsToPublish(EasyServerlessServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-serverless.php')], \array_values($paths));
        self::assertFileExists((string) \array_key_first($paths));
    }

    public function testHealthCheckRouteIsNotRegisteredWhenHealthIsDisabled(): void
    {
        $app = $this->registerProvider([
            'easy-serverless' => [
                'health' => [
                    'enabled' => false,
                ],
            ],
        ]);

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('The route easy-serverless/health-check could not be found.');

        $app->make('router')
            ->dispatch(Request::create('/easy-serverless/health-check'));
    }

    public function testHealthCheckRouteReturnsHealthChecksByDefault(): void
    {
        $app = $this->registerProvider();

        $response = $app->make('router')
            ->dispatch(Request::create('/easy-serverless/health-check'));

        self::assertSame(200, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            '{"checks":{"sanity":{"isHealthy":true,"reason":null}}}',
            (string) $response->getContent()
        );
    }

    public function testHealthCheckUsesTaggedCheckersAndLogger(): void
    {
        $healthChecker = new SomeHealthChecker();
        $healthChecker->invalidate('Some reason');
        $testHandler = new TestHandler();
        $app = $this->registerProvider();
        $app->instance(LoggerInterface::class, new Logger('app', [$testHandler]));
        $app->instance(SomeHealthChecker::class, $healthChecker);
        $app->tag([SomeHealthChecker::class], [ConfigTag::HealthChecker->value]);

        $response = $app->make('router')
            ->dispatch(Request::create('/easy-serverless/health-check'));

        self::assertSame(500, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            '{"checks":{"sanity":{"isHealthy":true,"reason":null},'
            . '"some-checker":{"isHealthy":false,"reason":"Some reason"}}}',
            (string) $response->getContent()
        );
        self::assertTrue($testHandler->hasDebugThatContains('Health check "some-checker" result: unhealthy'));
    }

    public function testPaginationFollowsPaginationProvider(): void
    {
        $app = $this->getApplication();
        $app->register(EasyPaginationServiceProvider::class);
        $app->register(EasyServerlessServiceProvider::class);
        $pagination = $app->make(PaginationInterface::class);
        $paginationProvider = $app->make(PaginationProviderInterface::class);
        $pages = [];

        foreach ([2, 3] as $page) {
            $paginationProvider->setResolver(static fn(): PaginationInterface => Pagination::create($page, 15));
            $pages[] = $pagination->getPage();
        }

        self::assertSame([2, 3], $pages);
    }

    #[RunInSeparateProcess]
    public function testPaginationIsNotRegisteredWithoutEasyPagination(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\str_starts_with($class, 'EonX\EasyPagination\\') === false) {
                    $autoloader($class);
                }
            });
        }

        $app = $this->registerProvider();

        self::assertFalse($app->bound(PaginationInterface::class));
    }

    public function testSqsHandlerAllowsQueryDurationHandlersToRunAgain(): void
    {
        $app = $this->registerProvider(['queue' => self::createQueueConfig()]);
        $connection = $app->make('db')
            ->connection();
        $handlerCallCount = 0;
        $connection->whenQueryingForLongerThan(5, static function () use (&$handlerCallCount): void {
            $handlerCallCount++;
        });
        $connection->logQuery('some-query', [], 10.0);

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        $connection->logQuery('some-query', [], 10.0);
        self::assertSame(2, $handlerCallCount);
    }

    public function testSqsHandlerChecksStateByDefault(): void
    {
        $app = $this->registerProvider(['queue' => self::createQueueConfig()]);
        $this->invalidateState($app);
        $throwable = null;

        try {
            $app->make(SqsHandler::class)
                ->handle(self::createSqsEvent(1), Context::fake());
        } catch (Throwable $throwable) {
        }

        self::assertSame('Some state is not valid.', $throwable?->getMessage());
        self::assertSame(0, JobHandlerStub::getFiredCount());
    }

    public function testSqsHandlerDoesNotAcceptQueueOfAnotherDriver(): void
    {
        $app = $this->registerProvider([
            'queue' => [
                'connections' => [
                    'sync' => [
                        'driver' => 'sync',
                    ],
                ],
                'default' => 'sync',
            ],
        ]);

        $this->expectExceptionObject(new RuntimeException('Default queue connection is not a SQS connection'));

        $app->make(SqsHandler::class);
    }

    public function testSqsHandlerDoesNotCheckStateWhenStateCheckIsDisabled(): void
    {
        $app = $this->registerProvider([
            'easy-serverless' => [
                'state' => [
                    'check' => false,
                ],
            ],
            'queue' => self::createQueueConfig(),
        ]);
        $this->invalidateState($app);

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        self::assertSame(1, JobHandlerStub::getFiredCount());
    }

    public function testSqsHandlerDoesNotRunJobAfterMaxRetriesOfQueueConnection(): void
    {
        $app = $this->registerProvider([
            'queue' => self::createQueueConfig([
                'max_retries' => 5,
            ]),
        ]);
        $sqsHandler = $app->make(SqsHandler::class);

        $resultOfLastAttempt = $sqsHandler->handle(self::createSqsEvent(5), Context::fake());
        $resultAfterLastAttempt = $sqsHandler->handle(self::createSqsEvent(6), Context::fake());

        self::assertNull($resultOfLastAttempt);
        self::assertSame(['batchItemFailures' => [['itemIdentifier' => 'some-id']]], $resultAfterLastAttempt);
        self::assertSame(1, JobHandlerStub::getFiredCount());
        self::assertCount(1, $this->sqsCommands);
    }

    public function testSqsHandlerDoesNotRunJobBelowTimeoutThresholdOfQueueConnection(): void
    {
        $app = $this->registerProvider([
            'queue' => self::createQueueConfig([
                'timeout_threshold_ms' => 600000,
            ]),
        ]);

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        self::assertSame(0, JobHandlerStub::getFiredCount());
    }

    public function testSqsHandlerForgetsScopedInstancesAndFacades(): void
    {
        $app = $this->registerProvider(['queue' => self::createQueueConfig()]);
        $app->scoped(SomeResetter::class);
        $scopedInstance = $app->make(SomeResetter::class);
        $app->instance('some-service', new SomeResetter());
        $facade = new class extends Facade {
            protected static function getFacadeAccessor(): string
            {
                return 'some-service';
            }
        };
        $facadeInstance = $facade::getFacadeRoot();
        $app->instance('some-service', new SomeResetter());

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        self::assertNotSame($scopedInstance, $app->make(SomeResetter::class));
        self::assertNotSame($facadeInstance, $facade::getFacadeRoot());
    }

    public function testSqsHandlerPassesRecordAndConnectionToJob(): void
    {
        $app = $this->registerProvider([
            'queue' => [
                'connections' => [
                    'custom' => [
                        'driver' => 'sqs',
                        'queue' => 'default-queue',
                    ],
                    'sync' => [
                        'driver' => 'sync',
                    ],
                ],
                'default' => 'sync',
                'failed' => [
                    'driver' => 'null',
                ],
            ],
        ]);
        $jobProcessing = null;
        $jobTimeout = null;
        $app->make('events')
            ->listen(
                JobProcessing::class,
                static function (JobProcessing $event) use (&$jobProcessing, &$jobTimeout): void {
                    $jobProcessing = $event;
                    $jobTimeout = \pcntl_alarm(0);
                }
            );
        $event = self::createSqsEvent(1);
        $event['Records'][0]['messageAttributes'] = [
            'some-attribute' => [
                'dataType' => 'String',
                'stringValue' => 'some-value',
            ],
        ];

        $sut = new SqsHandler($app, 'custom');

        $sut->handle($event, Context::fake());

        self::assertInstanceOf(JobProcessing::class, $jobProcessing);
        self::assertInstanceOf(SqsQueueJob::class, $jobProcessing->job);
        self::assertSame('custom', $jobProcessing->connectionName);
        self::assertSame('custom', $jobProcessing->job->getConnectionName());
        self::assertSame('some-queue', $jobProcessing->job->getQueue());
        self::assertSame([
            'Attributes' => [
                'ApproximateReceiveCount' => '1',
            ],
            'Body' => $event['Records'][0]['body'],
            'MessageAttributes' => $event['Records'][0]['messageAttributes'],
            'MessageId' => 'some-id',
            'ReceiptHandle' => 'some-receipt-handle',
        ], $jobProcessing->job->getSqsJob());
        self::assertEqualsWithDelta(299, $jobTimeout, 5);
    }

    public function testSqsHandlerRemovesContextOfLogChannel(): void
    {
        $app = $this->registerProvider(['queue' => self::createQueueConfig()]);
        $logger = $app->make('log');
        $logger->withContext(['some-key' => 'some-value']);

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        $logger->debug('some-message');
        /** @var \Monolog\Handler\TestHandler $testHandler */
        $testHandler = $logger->getLogger()
            ->getHandlers()[0];
        self::assertSame([], $testHandler->getRecords()[0]->context);
    }

    public function testSqsHandlerResetsLogContextAndQueryDuration(): void
    {
        $app = $this->registerProvider([
            'database' => [
                'connections' => [
                    'another' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                    'sqlite' => [
                        'database' => ':memory:',
                        'driver' => 'sqlite',
                    ],
                ],
                'default' => 'sqlite',
            ],
            'queue' => self::createQueueConfig(),
        ]);
        $connection = $app->make('db')
            ->connection();
        $connection->select('select 1');
        $connection->logQuery('some-query', [], 10.0);
        $anotherConnection = $app->make('db')
            ->connection('another');
        $anotherConnection->logQuery('some-query', [], 20.0);
        $logger = $app->make('log');
        $logger->shareContext(['some-key' => 'some-value']);

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        self::assertSame(1, JobHandlerStub::getFiredCount());
        self::assertSame([], $logger->sharedContext());
        self::assertSame(0.0, $connection->totalQueryDuration());
        self::assertSame(0.0, $anotherConnection->totalQueryDuration());
    }

    public function testSqsHandlerReturnsFailedJobsWithPartialBatchFailureOfQueueConnection(): void
    {
        $app = $this->registerProvider([
            'queue' => self::createQueueConfig([
                'partial_batch_failure' => true,
            ]),
        ]);

        $result = $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1, ['exception' => 'Some failure']), Context::fake());

        self::assertSame(['batchItemFailures' => [['itemIdentifier' => 'some-id']]], $result);
    }

    public function testSqsHandlerThrowsExceptionOfFailedJobByDefault(): void
    {
        $app = $this->registerProvider(['queue' => self::createQueueConfig()]);

        $this->expectExceptionObject(new RuntimeException('Some failure'));

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1, ['exception' => 'Some failure']), Context::fake());
    }

    private static function createQueueConfig(array $connectionConfig = []): array
    {
        return [
            'connections' => [
                'sqs' => [
                    'driver' => 'sqs',
                    'queue' => 'some-queue',
                    ...$connectionConfig,
                ],
            ],
            'default' => 'sqs',
            'failed' => [
                'driver' => 'null',
            ],
        ];
    }

    private static function createSqsEvent(int $receiveCount, array $data = []): array
    {
        return [
            'Records' => [
                [
                    'attributes' => [
                        'ApproximateReceiveCount' => (string) $receiveCount,
                    ],
                    'body' => \json_encode([
                        'data' => $data,
                        'displayName' => JobHandlerStub::class,
                        'job' => JobHandlerStub::class . '@fire',
                        'uuid' => 'some-id',
                    ], \JSON_THROW_ON_ERROR),
                    'eventSource' => 'aws:sqs',
                    'eventSourceARN' => 'arn:aws:sqs:ap-southeast-2:123456789012:some-queue',
                    'messageAttributes' => [],
                    'messageId' => 'some-id',
                    'receiptHandle' => 'some-receipt-handle',
                ],
            ],
        ];
    }

    private function invalidateState(Application $app): void
    {
        $stateChecker = new SomeStateChecker();
        $stateChecker->invalidate();
        $app->instance(SomeStateChecker::class, $stateChecker);
        $app->tag([SomeStateChecker::class], [ConfigTag::StateChecker->value]);
    }

    private function registerProvider(array $config = []): Application
    {
        $app = $this->getApplication([
            'cache' => [
                'default' => 'array',
                'stores' => [
                    'array' => [
                        'driver' => 'array',
                    ],
                ],
            ],
            'logging' => [
                'channels' => [
                    'test' => [
                        'driver' => 'monolog',
                        'handler' => TestHandler::class,
                    ],
                ],
                'default' => 'test',
            ],
            ...$config,
        ]);
        $app->register(FilesystemServiceProvider::class);
        $app->alias('queue', QueueManager::class);
        $app->bind(ExceptionHandler::class, Handler::class);
        $sqsClient = new SqsClient([
            'credentials' => false,
            'handler' => new MockHandler([
                function (CommandInterface $command): Result {
                    $this->sqsCommands[] = $command;

                    return new Result();
                },
            ]),
            'region' => 'ap-southeast-2',
        ]);
        $app->make(QueueManager::class)
            ->extend('sqs', static fn(): SqsConnectorStub => new SqsConnectorStub($sqsClient));
        $app->register(EasyServerlessServiceProvider::class);
        Facade::setFacadeApplication($app);
        $app->boot();

        return $app;
    }
}
