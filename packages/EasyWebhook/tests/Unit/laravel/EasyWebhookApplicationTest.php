<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Laravel;

use EonX\EasyLogging\Bundle\Enum\BundleParam as EasyLoggingBundleParam;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Trait\HttpClientUnitTestTrait;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Enum\WebhookStatus;
use EonX\EasyWebhook\Common\Factory\HttpClientFactory;
use EonX\EasyWebhook\Common\Factory\HttpClientFactoryInterface;
use EonX\EasyWebhook\Common\Middleware\AsyncMiddleware;
use EonX\EasyWebhook\Common\Middleware\BodyFormatterMiddleware;
use EonX\EasyWebhook\Common\Middleware\EventHeaderMiddleware;
use EonX\EasyWebhook\Common\Middleware\EventsMiddleware;
use EonX\EasyWebhook\Common\Middleware\HandleExceptionsMiddleware;
use EonX\EasyWebhook\Common\Middleware\IdHeaderMiddleware;
use EonX\EasyWebhook\Common\Middleware\LockMiddleware;
use EonX\EasyWebhook\Common\Middleware\MethodMiddleware;
use EonX\EasyWebhook\Common\Middleware\MiddlewareInterface;
use EonX\EasyWebhook\Common\Middleware\RerunMiddleware;
use EonX\EasyWebhook\Common\Middleware\ResetStoreMiddleware;
use EonX\EasyWebhook\Common\Middleware\SendAfterMiddleware;
use EonX\EasyWebhook\Common\Middleware\SendWebhookMiddleware;
use EonX\EasyWebhook\Common\Middleware\SignatureHeaderMiddleware;
use EonX\EasyWebhook\Common\Middleware\StatusAndAttemptMiddleware;
use EonX\EasyWebhook\Common\Middleware\StoreMiddleware;
use EonX\EasyWebhook\Common\Middleware\SyncRetryMiddleware;
use EonX\EasyWebhook\Common\Strategy\MultiplierWebhookRetryStrategy;
use EonX\EasyWebhook\Common\Strategy\WebhookRetryStrategyInterface;
use EonX\EasyWebhook\Laravel\EasyWebhookServiceProvider;
use EonX\EasyWebhook\Tests\Fixture\App\Signer\SecretWebhookSigner;
use Illuminate\Foundation\Application;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\HttpClient\MockHttpClient;

final class EasyWebhookApplicationTest extends AbstractLaravelTestCase
{
    use HttpClientUnitTestTrait;

    /**
     * @see testHttpClientFactoryUsesConfig
     */
    public static function provideHttpClientConfig(): iterable
    {
        yield 'Defaults' => [
            'config' => [],
            'expectedFactory' => new HttpClientFactory(
                blockPrivateNetworks: true,
                extraBlockedRanges: [],
                allowedRanges: [],
                requestLimitsEnabled: true,
                timeout: 10,
                maxDuration: 30,
                maxResponseBytes: 1048576,
                allowedHosts: []
            ),
        ];

        yield 'Custom' => [
            'config' => [
                'easy-webhook.request_limits.enabled' => false,
                'easy-webhook.request_limits.max_duration' => 22,
                'easy-webhook.request_limits.max_response_bytes' => 33,
                'easy-webhook.request_limits.timeout' => 11,
                'easy-webhook.ssrf_protection.allowed_hosts' => ['some-host.example'],
                'easy-webhook.ssrf_protection.allowed_ranges' => ['10.0.0.0/8'],
                'easy-webhook.ssrf_protection.enabled' => false,
                'easy-webhook.ssrf_protection.extra_blocked_ranges' => ['203.0.113.0/24'],
            ],
            'expectedFactory' => new HttpClientFactory(
                blockPrivateNetworks: false,
                extraBlockedRanges: ['203.0.113.0/24'],
                allowedRanges: ['10.0.0.0/8'],
                requestLimitsEnabled: false,
                timeout: 11,
                maxDuration: 22,
                maxResponseBytes: 33,
                allowedHosts: ['some-host.example']
            ),
        ];

        yield 'Request limits as null' => [
            'config' => [
                'easy-webhook.request_limits.max_duration' => null,
                'easy-webhook.request_limits.max_response_bytes' => null,
                'easy-webhook.request_limits.timeout' => null,
            ],
            'expectedFactory' => new HttpClientFactory(
                blockPrivateNetworks: true,
                extraBlockedRanges: [],
                allowedRanges: [],
                requestLimitsEnabled: true,
                timeout: 10,
                maxDuration: 30,
                maxResponseBytes: 1048576,
                allowedHosts: []
            ),
        ];
    }

    /**
     * @see testWebhookIsSentWithConfiguredMethodAndHeaders
     */
    public static function provideWebhookConfig(): iterable
    {
        yield 'Defaults' => [
            'config' => [],
            'expectedMethod' => 'POST',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
                'X-Webhook-Event' => 'some-event',
                'X-Webhook-Id' => 'some-webhook',
            ],
        ];

        yield 'Custom headers' => [
            'config' => [
                'easy-webhook.event.header' => 'X-Some-Event',
                'easy-webhook.id.header' => 'X-Some-Id',
                'easy-webhook.method' => 'PUT',
                'easy-webhook.signature.enabled' => true,
                'easy-webhook.signature.header' => 'X-Some-Signature',
                'easy-webhook.signature.secret' => 'some-secret',
            ],
            'expectedMethod' => 'PUT',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
                'X-Some-Event' => 'some-event',
                'X-Some-Id' => 'some-webhook',
                'X-Some-Signature' => 'b51dd0548cd0b856a4e9327af9fd1163f5c97adf627a2a1b978fa1a81cbcec49',
            ],
        ];

        yield 'Custom signer' => [
            'config' => [
                'easy-webhook.signature.enabled' => true,
                'easy-webhook.signature.secret' => 'some-secret',
                'easy-webhook.signature.signer' => SecretWebhookSigner::class,
            ],
            'expectedMethod' => 'POST',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
                'X-Webhook-Event' => 'some-event',
                'X-Webhook-Id' => 'some-webhook',
                'X-Webhook-Signature' => 'some-secret{"some-key":"some-value"}',
            ],
        ];

        yield 'Event and ID headers disabled' => [
            'config' => [
                'easy-webhook.event.enabled' => false,
                'easy-webhook.id.enabled' => false,
            ],
            'expectedMethod' => 'POST',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
            ],
        ];
    }

    public function testBodyIsNotFormattedWithoutDefaultMiddleware(): void
    {
        $app = $this->getApp([
            'easy-webhook.use_default_middleware' => false,
        ]);
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks');
        $webhook = Webhook::create('https://some-url.example/webhooks', [
            'some-key' => 'some-value',
        ])->sendNow();

        $result = $app->make(WebhookClientInterface::class)
            ->sendWebhook($webhook);

        self::assertTrue($result->isSuccessful());
        self::assertNull($webhook->getBodyAsString());
    }

    public function testConfigFileIsPublished(): void
    {
        $app = $this->getApp();

        $result = ServiceProvider::pathsToPublish(EasyWebhookServiceProvider::class);

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-webhook.php' => $app->basePath('config/easy-webhook.php'),
            ],
            $result
        );
    }

    public function testFailedWebhookIsSentAgainSynchronouslyWhenAsyncIsDisabled(): void
    {
        $app = $this->getApp([
            'easy-webhook.send_async' => false,
        ]);

        self::assertFailedWebhookIsSentAgain($app);
    }

    #[RunInSeparateProcess]
    public function testFailedWebhookIsSentAgainSynchronouslyWhenEasyLoggingIsNotInstalled(): void
    {
        self::hideClass(EasyLoggingBundleParam::class);
        $app = $this->getApp([
            'easy-webhook.send_async' => false,
        ]);

        self::assertFailedWebhookIsSentAgain($app);
    }

    /**
     * @param array<string, array|bool|int|string|null> $config
     */
    #[DataProvider('provideHttpClientConfig')]
    public function testHttpClientFactoryUsesConfig(array $config, HttpClientFactory $expectedFactory): void
    {
        $app = $this->getApp($config);

        $result = $app->make(HttpClientFactoryInterface::class);

        self::assertEquals($expectedFactory, $result);
    }

    public function testMiddlewareHavePriorities(): void
    {
        $app = $this->getApp([
            'easy-webhook.signature.enabled' => true,
            'easy-webhook.signature.secret' => 'some-secret',
        ]);

        $result = $app->make(ConfigServiceId::Stack->value)
            ->getMiddleware();

        self::assertSame(
            [
                [LockMiddleware::class, -5006],
                [StoreMiddleware::class, -5005],
                [EventsMiddleware::class, -5004],
                [StatusAndAttemptMiddleware::class, -5003],
                [HandleExceptionsMiddleware::class, -5002],
                [ResetStoreMiddleware::class, -5001],
                [RerunMiddleware::class, -5000],
                [BodyFormatterMiddleware::class, 0],
                [EventHeaderMiddleware::class, 0],
                [IdHeaderMiddleware::class, 0],
                [SignatureHeaderMiddleware::class, 100],
                [MethodMiddleware::class, 5000],
                [SendAfterMiddleware::class, 5001],
                [AsyncMiddleware::class, 5002],
                [SyncRetryMiddleware::class, 5003],
                [SendWebhookMiddleware::class, 5004],
            ],
            \array_map(
                static fn(MiddlewareInterface $middleware): array => [$middleware::class, $middleware->getPriority()],
                $result
            )
        );
    }

    /**
     * @param array<string, bool|string> $config
     * @param \Symfony\Component\HttpFoundation\Request::METHOD_* $expectedMethod
     * @param array<string, string> $expectedHeaders
     */
    #[DataProvider('provideWebhookConfig')]
    public function testWebhookIsSentWithConfiguredMethodAndHeaders(
        array $config,
        string $expectedMethod,
        array $expectedHeaders,
    ): void {
        $app = $this->getApp($config);
        self::arrangeHttpResponse(
            method: $expectedMethod,
            url: 'https://some-url.example/webhooks',
            json: [
                'some-key' => 'some-value',
            ],
            headers: $expectedHeaders
        );
        $webhook = Webhook::fromArray([
            'body' => [
                'some-key' => 'some-value',
            ],
            'event' => 'some-event',
            'id' => 'some-webhook',
            'send_now' => 1,
            'url' => 'https://some-url.example/webhooks',
        ]);

        $result = $app->make(WebhookClientInterface::class)
            ->sendWebhook($webhook);

        self::assertTrue($result->isSuccessful());
        self::assertEquals($expectedHeaders, $webhook->getHttpClientOptions()['headers'] ?? []);
    }

    private static function assertFailedWebhookIsSentAgain(Application $app): void
    {
        $app->instance(WebhookRetryStrategyInterface::class, new MultiplierWebhookRetryStrategy(1));
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks', responseCode: 500);
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks');
        $webhook = Webhook::create('https://some-url.example/webhooks')->maxAttempt(3);
        $loggedMessages = [];
        $app->make('events')
            ->listen(MessageLogged::class, static function (MessageLogged $event) use (&$loggedMessages): void {
                $loggedMessages[] = $event->message;
            });

        $result = $app->make(WebhookClientInterface::class)
            ->sendWebhook($webhook);

        self::assertTrue($result->isSuccessful());
        self::assertSame(WebhookStatus::Success, $webhook->getStatus());
        self::assertSame(2, $webhook->getCurrentAttempt());
        self::assertStringContainsString('Using the synchronous retry', \implode("\n", $loggedMessages));
    }

    /**
     * @param array<string, array|bool|int|string|null>|null $config
     */
    private function getApp(?array $config = null): Application
    {
        $app = $this->getApplication(null, $config);
        $app->instance(ConfigServiceId::HttpClient->value, new MockHttpClient(new TestResponseFactory()));

        return $app;
    }
}
