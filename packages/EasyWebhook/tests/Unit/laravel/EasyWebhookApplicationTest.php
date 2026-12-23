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
use EonX\EasyWebhook\Common\Strategy\MultiplierWebhookRetryStrategy;
use EonX\EasyWebhook\Common\Strategy\WebhookRetryStrategyInterface;
use EonX\EasyWebhook\Laravel\EasyWebhookServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\HttpClient\MockHttpClient;

final class EasyWebhookApplicationTest extends AbstractLaravelTestCase
{
    use HttpClientUnitTestTrait;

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

        $result = $app->make(WebhookClientInterface::class)
            ->sendWebhook($webhook);

        self::assertTrue($result->isSuccessful());
        self::assertSame(WebhookStatus::Success, $webhook->getStatus());
        self::assertSame(2, $webhook->getCurrentAttempt());
    }

    /**
     * @param array<string, bool|string>|null $config
     */
    private function getApp(?array $config = null): Application
    {
        $app = $this->getApplication(null, $config);
        $app->instance(ConfigServiceId::HttpClient->value, new MockHttpClient(new TestResponseFactory()));

        return $app;
    }
}
