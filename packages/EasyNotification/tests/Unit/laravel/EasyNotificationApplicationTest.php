<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Unit\Laravel;

use Aws\MockHandler;
use Aws\Result;
use Aws\Sqs\SqsClient;
use EonX\EasyNotification\Bundle\Enum\ConfigServiceId;
use EonX\EasyNotification\Client\NotificationClientInterface;
use EonX\EasyNotification\Factory\QueueTransportFactoryInterface;
use EonX\EasyNotification\Laravel\EasyNotificationServiceProvider;
use EonX\EasyNotification\Message\MessageInterface;
use EonX\EasyNotification\Provider\ConfigProvider;
use EonX\EasyNotification\Provider\ConfigProviderInterface;
use EonX\EasyNotification\Provider\SubscribeInfoProviderInterface;
use EonX\EasyNotification\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyNotification\Tests\Stub\Factory\SqsQueueTransportFactoryStub;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use Illuminate\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\Exception\InvalidArgumentException;
use Symfony\Component\HttpClient\MockHttpClient;

final class EasyNotificationApplicationTest extends AbstractApplicationTestCase
{
    private ?Application $app = null;

    protected function tearDown(): void
    {
        $this->app?->flush();
        $this->app = null;
        Application::setInstance();

        parent::tearDown();
    }

    /**
     * @see testConfigIsRequestedAgainAfterExpiry
     */
    public static function provideExpiryData(): iterable
    {
        yield 'Default expiry' => [
            'config' => [],
            'expiresAfter' => 3600,
        ];

        yield 'Custom expiry' => [
            'config' => [
                'config_expires_after' => 60,
            ],
            'expiresAfter' => 60,
        ];
    }

    #[DataProvider('provideExpiryData')]
    public function testConfigIsRequestedAgainAfterExpiry(array $config, int $expiresAfter): void
    {
        $app = $this->getApp($config);
        $clock = new MockClock();
        $app->instance(ConfigServiceId::ConfigCache->value, new ArrayAdapter(clock: $clock));
        $app->singleton(
            ConfigProviderInterface::class,
            static fn(): ConfigProviderInterface => new ConfigProvider(
                'https://some-api-url.com',
                new MockHttpClient(new TestResponseFactory())
            )
        );
        self::arrangeConfigResponse('first-secret');
        self::arrangeConfigResponse('second-secret');
        $sut = $app->make(ConfigProviderInterface::class);

        $firstConfig = $sut->provide('some-api-key', 'some-provider');
        $clock->sleep($expiresAfter - 5);
        $cachedConfig = $sut->provide('some-api-key', 'some-provider');
        $clock->sleep(10);
        $secondConfig = $sut->provide('some-api-key', 'some-provider');

        self::assertSame('first-secret', $firstConfig->getSecret());
        self::assertSame('first-secret', $cachedConfig->getSecret());
        self::assertSame('second-secret', $secondConfig->getSecret());
    }

    public function testConfigRequestUsesApiUrl(): void
    {
        $sut = $this->getApp([
            'api_url' => 'some-api-url-without-scheme',
        ])->make(ConfigProviderInterface::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"some-api-url-without-scheme/providers/some-provider"');

        $sut->provide('some-api-key', 'some-provider');
    }

    public function testItPublishesConfigFile(): void
    {
        $app = $this->getApp();

        $result = ServiceProvider::pathsToPublish(EasyNotificationServiceProvider::class);

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-notification.php' => $app->basePath(
                    'config/easy-notification.php'
                ),
            ],
            $result
        );
    }

    #[DataProvider('provideMessages')]
    public function testSendSignsMessageBody(
        MessageInterface $message,
        string $expectedBody,
        string $expectedSignature,
        string $expectedType,
    ): void {
        $app = $this->getApp();
        $sqsHandler = new MockHandler([new Result()]);
        $sqsClient = new SqsClient([
            'credentials' => [
                'key' => 'some-key',
                'secret' => 'some-secret',
            ],
            'handler' => $sqsHandler,
            'region' => 'ap-southeast-2',
            'version' => 'latest',
        ]);
        $app->instance(QueueTransportFactoryInterface::class, new SqsQueueTransportFactoryStub($sqsClient));
        $sut = $app->make(NotificationClientInterface::class);

        $sut->withConfig(self::createConfig())
            ->send($message);

        self::assertSqsMessageSent($sqsHandler, $expectedBody, $expectedSignature, $expectedType);
    }

    public function testSubscribeInfoRequestUsesApiUrl(): void
    {
        $sut = $this->getApp([
            'api_url' => 'some-api-url-without-scheme',
        ])->make(SubscribeInfoProviderInterface::class);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"some-api-url-without-scheme/providers/some-provider/subscribe-info"');

        $sut->provide('some-api-key', 'some-provider', ['some-topic']);
    }

    private function getApp(?array $config = null): Application
    {
        $this->app = new Application(__DIR__);
        $this->app->instance('config', new Repository([
            'easy-notification' => [
                'api_url' => 'https://some-api-url.com',
                ...$config ?? [],
            ],
        ]));
        $this->app->register(EasyNotificationServiceProvider::class);
        $this->app->boot();

        return $this->app;
    }
}
