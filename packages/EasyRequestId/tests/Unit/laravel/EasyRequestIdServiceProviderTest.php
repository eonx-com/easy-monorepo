<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Unit\Laravel;

use EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent;
use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Laravel\EasyRequestIdServiceProvider;
use EonX\EasyRequestId\Laravel\Middleware\RequestIdMiddleware;
use EonX\EasyRequestId\Tests\Fixture\App\Listener\SentRequestListener;
use EonX\EasyRequestId\Tests\Fixture\Job\SomeJob;
use EonX\EasyTest\HttpClient\Trait\HttpClientApplicationTestTrait;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId as EasyWebhookConfigServiceId;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\ServiceProvider;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

final class EasyRequestIdServiceProviderTest extends AbstractLaravelTestCase
{
    use HttpClientApplicationTestTrait;

    /**
     * @see testItRegistersEasyErrorHandlerIntegrationOnlyWhenEnabled
     * @see testItRegistersEasyHttpClientIntegrationOnlyWhenEnabled
     * @see testItRegistersEasyLoggingIntegrationOnlyWhenEnabled
     * @see testItRegistersEasyWebhookIntegrationOnlyWhenEnabled
     */
    public static function provideIntegrationData(): iterable
    {
        yield 'enabled' => [
            'config' => [],
            'expectedCorrelationId' => 'correlation-id',
            'expectedRequestId' => 'request-id',
        ];

        yield 'disabled' => [
            'config' => [
                'easy-request-id.easy_error_handler' => false,
                'easy-request-id.easy_http_client' => false,
                'easy-request-id.easy_logging' => false,
                'easy-request-id.easy_webhook' => false,
            ],
            'expectedCorrelationId' => null,
            'expectedRequestId' => null,
        ];
    }

    public function testItAddsRequestIdsToJob(): void
    {
        $app = $this->getApplication();
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        $app->make(Dispatcher::class)
            ->dispatch(new SomeJob());
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'other-correlation-id',
            'X-REQUEST-ID' => 'other-request-id',
        ]);

        $this->runWorker();

        $extra = $this->getLogRecord(SomeJob::LOG_MESSAGE)
            ->extra;
        self::assertSame('correlation-id', $extra['X-CORRELATION-ID'] ?? null);
        self::assertSame('request-id', $extra['X-REQUEST-ID'] ?? null);
    }

    public function testItKeepsCurrentIdsWhenJobPayloadIsInvalid(): void
    {
        $app = $this->getApplication();
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        $queue = $app->make('queue')
            ->connection();
        $queue->pushRaw('not-json');

        $app->make('events')
            ->dispatch(new JobProcessing('database', $queue->pop()));

        $requestIdProvider = $app->make(RequestIdProviderInterface::class);
        self::assertSame('correlation-id', $requestIdProvider->getCorrelationId());
        self::assertSame('request-id', $requestIdProvider->getRequestId());
    }

    public function testItPublishesConfig(): void
    {
        $app = $this->getApplication();

        $paths = ServiceProvider::pathsToPublish(EasyRequestIdServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-request-id.php')], \array_values($paths));
        self::assertFileExists((string) \array_key_first($paths));
    }

    #[DataProvider('provideIntegrationData')]
    public function testItRegistersEasyErrorHandlerIntegrationOnlyWhenEnabled(
        array $config,
        ?string $expectedCorrelationId,
        ?string $expectedRequestId,
    ): void {
        $this->getApplication($config);

        $response = $this->handleRequest('/failure', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame($expectedCorrelationId, $response->headers->get('X-CORRELATION-ID'));
        self::assertSame($expectedRequestId, $response->headers->get('X-REQUEST-ID'));
    }

    #[DataProvider('provideIntegrationData')]
    public function testItRegistersEasyHttpClientIntegrationOnlyWhenEnabled(
        array $config,
        ?string $expectedCorrelationId,
        ?string $expectedRequestId,
    ): void {
        $app = $this->getApplication($config);
        $sentRequestListener = new SentRequestListener();
        $app->make('events')
            ->listen(HttpRequestSentEvent::class, $sentRequestListener(...));
        self::arrangeHttpResponse('https://example.com/');
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        $app->make(EasyWebhookConfigServiceId::HttpClient->value)
            ->request('GET', 'https://example.com/')
            ->getContent();

        $headers = $sentRequestListener->getHeaders();
        self::assertSame($expectedCorrelationId, $headers['X-CORRELATION-ID'] ?? null);
        self::assertSame($expectedRequestId, $headers['X-REQUEST-ID'] ?? null);
    }

    #[DataProvider('provideIntegrationData')]
    public function testItRegistersEasyLoggingIntegrationOnlyWhenEnabled(
        array $config,
        ?string $expectedCorrelationId,
        ?string $expectedRequestId,
    ): void {
        $app = $this->getApplication($config);
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        $app->make(LoggerInterface::class)
            ->info('Some log.');

        $extra = $this->getLogRecord('Some log.')
            ->extra;
        self::assertSame($expectedCorrelationId, $extra['X-CORRELATION-ID'] ?? null);
        self::assertSame($expectedRequestId, $extra['X-REQUEST-ID'] ?? null);
    }

    #[DataProvider('provideIntegrationData')]
    public function testItRegistersEasyWebhookIntegrationOnlyWhenEnabled(
        array $config,
        ?string $expectedCorrelationId,
        ?string $expectedRequestId,
    ): void {
        $app = $this->getApplication(config: $config, excludedProviders: [EasyLoggingServiceProvider::class]);
        self::arrangeHttpResponse('https://example.com/webhook');
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        $result = $app->make(WebhookClientInterface::class)
            ->sendWebhook(Webhook::create('https://example.com/webhook'));

        $headers = $result->getWebhook()
            ->getHttpClientOptions()['headers'] ?? [];
        self::assertTrue($result->isSuccessful());
        self::assertSame($expectedCorrelationId, $headers['X-CORRELATION-ID'] ?? null);
        self::assertSame($expectedRequestId, $headers['X-REQUEST-ID'] ?? null);
    }

    public function testItResolvesIdsFromMatchedRoute(): void
    {
        $response = $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
        ]);

        /** @var array<string, string> $ids */
        $ids = \json_decode((string) $response->getContent(), true);
        self::assertSame('correlation-id', $ids['correlation_id']);
        self::assertSame('correlation-id', $ids['correlation_id_header']);
        self::assertTrue(Uuid::isValid($ids['request_id']));
        self::assertSame($ids['request_id'], $ids['request_id_header']);
    }

    public function testItUsesNewIdsWhenJobPayloadHasNoIds(): void
    {
        $app = $this->getApplication();
        $this->handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        $app->make(Dispatcher::class)
            ->dispatch(new SomeJob());
        $app->make('db')
            ->table('jobs')
            ->update([
                'payload->easy_request_id' => null,
            ]);

        $this->runWorker();

        $extra = $this->getLogRecord(SomeJob::LOG_MESSAGE)
            ->extra;
        self::assertIsString($extra['X-CORRELATION-ID'] ?? null);
        self::assertIsString($extra['X-REQUEST-ID'] ?? null);
        self::assertTrue(Uuid::isValid($extra['X-CORRELATION-ID']));
        self::assertTrue(Uuid::isValid($extra['X-REQUEST-ID']));
    }

    public function testMiddlewareResolvesIdsWhenNoRouteMatched(): void
    {
        $this->getApplication(middleware: [RequestIdMiddleware::class]);

        $response = $this->handleRequest('/not-found', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame('correlation-id', $response->headers->get('X-CORRELATION-ID'));
        self::assertSame('request-id', $response->headers->get('X-REQUEST-ID'));
    }

    public function testSanity(): void
    {
        $app = $this->getApplication();
        $requestIdProvider = $app->make(RequestIdProviderInterface::class);

        self::assertTrue(Uuid::isValid($requestIdProvider->getCorrelationId()));
        self::assertTrue(Uuid::isValid($requestIdProvider->getRequestId()));
    }

    private function getLogRecord(string $message): LogRecord
    {
        $record = \array_find(
            $this->logHandler->getRecords(),
            static fn(LogRecord $record): bool => $record->message === $message
        );
        self::assertInstanceOf(LogRecord::class, $record);

        return $record;
    }

    private function runWorker(): void
    {
        $this->getApplication()
            ->make('queue.worker')
            ->runNextJob('database', 'default', new WorkerOptions());
    }
}
