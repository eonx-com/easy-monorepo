<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Unit\Laravel;

use Bugsnag\Client;
use Carbon\CarbonImmutable;
use EonX\EasyEventDispatcher\Laravel\EasyEventDispatcherServiceProvider;
use EonX\EasyHttpClient\Bundle\Enum\ConfigServiceId;
use EonX\EasyHttpClient\Bundle\Enum\ConfigTag;
use EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent;
use EonX\EasyHttpClient\Common\HttpClient\WithEventsHttpClient;
use EonX\EasyHttpClient\Common\Listener\AwsMessagingRequestSanitizerListener;
use EonX\EasyHttpClient\Common\ValueObject\RequestData;
use EonX\EasyHttpClient\EasyBugsnag\Listener\HttpRequestSentBreadcrumbListener;
use EonX\EasyHttpClient\Laravel\EasyHttpClientServiceProvider;
use EonX\EasyHttpClient\PsrLogger\Listener\LogHttpRequestSentListener;
use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\AnotherHeaderModifier;
use EonX\EasyHttpClient\Tests\Fixture\App\Modifier\SomeHeaderModifier;
use EonX\EasyHttpClient\Tests\Stub\Logger\LoggerStub;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId as EasyWebhookConfigServiceId;
use EonX\EasyWebhook\Laravel\EasyWebhookServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class EasyHttpClientServiceProviderTest extends AbstractLaravelTestCase
{
    /**
     * @see testEasyBugsnagListenerFollowsConfig
     * @see testPsrLoggerListenerFollowsConfig
     */
    public static function provideEnabledValues(): iterable
    {
        yield 'enabled' => [true];

        yield 'disabled' => [false];
    }

    /**
     * @see testDecoratedEasyWebhookClientAppliesTaggedModifiers
     */
    public static function provideModifiersData(): iterable
    {
        yield 'default config' => [
            'modifiersConfig' => null,
            'expectedHeaders' => ['X-Another: another-value', 'X-Some: some-value'],
        ];

        yield 'modifiers are disabled' => [
            'modifiersConfig' => [
                'enabled' => false,
                'whitelist' => null,
            ],
            'expectedHeaders' => [],
        ];

        yield 'whitelist' => [
            'modifiersConfig' => [
                'enabled' => null,
                'whitelist' => [SomeHeaderModifier::class],
            ],
            'expectedHeaders' => ['X-Some: some-value'],
        ];
    }

    public function testAwsMessagingRequestSanitizerListenerRunsBeforeLogListener(): void
    {
        $app = $this->getApp([
            'easy-http-client' => [
                'easy_bugsnag' => [
                    'enabled' => false,
                ],
            ],
        ]);
        $logger = new LoggerStub();
        $app->instance(LoggerInterface::class, $logger);

        $app->make('events')
            ->dispatch(new HttpRequestSentEvent(new RequestData(
                method: 'POST',
                options: [
                    'body' => 'Action=Publish&Message=Your+code+is+123456',
                ],
                sentAt: CarbonImmutable::parse('2026-01-01 00:00:00'),
                url: 'https://sns.ap-southeast-2.amazonaws.com/'
            )));

        self::assertSame(
            'Action=Publish&Message=*REDACTED*',
            $logger->getRecords()[0]['context']['http_options']['body']
        );
    }

    public function testConfigFileIsPublished(): void
    {
        $app = $this->getApp();

        $paths = ServiceProvider::pathsToPublish(EasyHttpClientServiceProvider::class);

        self::assertCount(1, $paths);
        self::assertFileEquals(
            __DIR__ . '/../../../laravel/config/easy-http-client.php',
            (string) \array_key_first($paths)
        );
        self::assertSame($app->basePath('config/easy-http-client.php'), \reset($paths));
    }

    public function testDecorateEasyWebhookClient(): void
    {
        $app = $this->getApp([
            'easy-http-client' => [
                'decorate_easy_webhook_client' => true,
            ],
        ], [
            EasyEventDispatcherServiceProvider::class,
            EasyWebhookServiceProvider::class,
        ]);

        self::assertInstanceOf(
            WithEventsHttpClient::class,
            $app->get(EasyWebhookConfigServiceId::HttpClient->value)
        );
    }

    #[DataProvider('provideModifiersData')]
    public function testDecoratedEasyWebhookClientAppliesTaggedModifiers(
        ?array $modifiersConfig,
        array $expectedHeaders,
    ): void {
        $config = [
            'decorate_easy_webhook_client' => true,
            'easy_bugsnag' => [
                'enabled' => false,
            ],
        ];
        if ($modifiersConfig !== null) {
            $config['modifiers'] = $modifiersConfig;
        }
        $app = $this->getApp([
            'easy-http-client' => $config,
        ], [
            EasyEventDispatcherServiceProvider::class,
            EasyWebhookServiceProvider::class,
        ]);
        $logger = new LoggerStub();
        $app->instance(LoggerInterface::class, $logger);
        $app->singleton(
            EasyWebhookConfigServiceId::HttpClient->value,
            static fn(): MockHttpClient => new MockHttpClient(new MockResponse('some-content'))
        );
        $app->tag([AnotherHeaderModifier::class, SomeHeaderModifier::class], ConfigTag::RequestDataModifier->value);

        $app->make(EasyWebhookConfigServiceId::HttpClient->value)
            ->request('GET', 'https://eonx.com/')
            ->getContent();

        $records = $logger->getRecords();
        self::assertCount(2, $records);
        self::assertSame($expectedHeaders, $records[0]['context']['http_options']['headers'] ?? []);
        self::assertSame('some-content', $records[1]['context']['content']);
    }

    public function testDefaultConfigDoesNotDecorateEasyWebhookClient(): void
    {
        $app = $this->getApp(providers: [
            EasyEventDispatcherServiceProvider::class,
            EasyWebhookServiceProvider::class,
        ]);

        self::assertNotInstanceOf(
            WithEventsHttpClient::class,
            $app->get(EasyWebhookConfigServiceId::HttpClient->value)
        );
    }

    public function testDefaultConfigRegistersAllListeners(): void
    {
        $app = $this->getApp();

        self::assertSame(
            [
                AwsMessagingRequestSanitizerListener::class,
                HttpRequestSentBreadcrumbListener::class,
                LogHttpRequestSentListener::class,
            ],
            self::getListeners($app)
        );
    }

    #[DataProvider('provideEnabledValues')]
    public function testEasyBugsnagListenerFollowsConfig(bool $enabled): void
    {
        $app = $this->getApp([
            'easy-http-client' => [
                'easy_bugsnag' => [
                    'enabled' => $enabled,
                ],
                'psr_logger' => [
                    'enabled' => false,
                ],
            ],
        ]);

        self::assertSame(
            $enabled,
            \in_array(HttpRequestSentBreadcrumbListener::class, self::getListeners($app), true)
        );
    }

    #[RunInSeparateProcess]
    public function testEasyBugsnagListenerIsNotRegisteredWhenBugsnagIsNotInstalled(): void
    {
        self::hideClass(Client::class);

        $app = $this->getApp();

        self::assertSame(
            [AwsMessagingRequestSanitizerListener::class, LogHttpRequestSentListener::class],
            self::getListeners($app)
        );
    }

    public function testHttpClientIsRegisteredAsSingleton(): void
    {
        $app = $this->getApp(providers: [EasyEventDispatcherServiceProvider::class]);

        $httpClient = $app->make(ConfigServiceId::HttpClient->value);

        self::assertInstanceOf(WithEventsHttpClient::class, $httpClient);
        self::assertSame($httpClient, $app->make(ConfigServiceId::HttpClient->value));
    }

    #[RunInSeparateProcess]
    public function testHttpClientIsRegisteredWhenEasyWebhookIsNotInstalled(): void
    {
        self::hideClass(EasyWebhookConfigServiceId::class);

        $app = $this->getApp([
            'easy-http-client' => [
                'decorate_easy_webhook_client' => true,
            ],
        ], [
            EasyEventDispatcherServiceProvider::class,
        ]);

        self::assertInstanceOf(WithEventsHttpClient::class, $app->make(ConfigServiceId::HttpClient->value));
    }

    #[DataProvider('provideEnabledValues')]
    public function testPsrLoggerListenerFollowsConfig(bool $enabled): void
    {
        $app = $this->getApp([
            'easy-http-client' => [
                'easy_bugsnag' => [
                    'enabled' => false,
                ],
                'psr_logger' => [
                    'enabled' => $enabled,
                ],
            ],
        ]);

        self::assertSame(
            $enabled,
            \in_array(LogHttpRequestSentListener::class, self::getListeners($app), true)
        );
    }

    /**
     * @return string[]
     */
    private static function getListeners(Application $app): array
    {
        return $app->make('events')
            ->getRawListeners()[HttpRequestSentEvent::class];
    }
}
