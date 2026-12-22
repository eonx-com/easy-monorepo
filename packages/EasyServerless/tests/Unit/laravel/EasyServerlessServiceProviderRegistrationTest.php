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
use EonX\EasyServerless\Bundle\Enum\ConfigTag;
use EonX\EasyServerless\Laravel\EasyServerlessServiceProvider;
use EonX\EasyServerless\Laravel\SqsHandlers\SqsHandler;
use EonX\EasyServerless\Tests\Fixture\App\Checker\SomeStateChecker;
use EonX\EasyServerless\Tests\Stub\Connector\SqsConnectorStub;
use EonX\EasyServerless\Tests\Stub\JobHandler\JobHandlerStub;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Queue\QueueManager;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ServiceProvider;
use Monolog\Handler\NullHandler;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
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

    public function testSqsHandlerResetsLogContextAndQueryDuration(): void
    {
        $app = $this->registerProvider(['queue' => self::createQueueConfig()]);
        $connection = $app->make('db')
            ->connection();
        $connection->select('select 1');
        $connection->logQuery('some-query', [], 10.0);
        $logger = $app->make('log');
        $logger->shareContext(['some-key' => 'some-value']);

        $app->make(SqsHandler::class)
            ->handle(self::createSqsEvent(1), Context::fake());

        self::assertSame(1, JobHandlerStub::getFiredCount());
        self::assertSame([], $logger->sharedContext());
        self::assertSame(0.0, $connection->totalQueryDuration());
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
                    'null' => [
                        'driver' => 'monolog',
                        'handler' => NullHandler::class,
                    ],
                ],
                'default' => 'null',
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
