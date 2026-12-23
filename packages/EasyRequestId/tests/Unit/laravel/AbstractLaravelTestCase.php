<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Unit\Laravel;

use EonX\EasyErrorHandler\Laravel\EasyErrorHandlerServiceProvider;
use EonX\EasyEventDispatcher\Laravel\EasyEventDispatcherServiceProvider;
use EonX\EasyHttpClient\Laravel\EasyHttpClientServiceProvider;
use EonX\EasyLock\Laravel\EasyLockServiceProvider;
use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use EonX\EasyRandom\Laravel\EasyRandomServiceProvider;
use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Laravel\EasyRequestIdServiceProvider;
use EonX\EasyRequestId\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId as EasyWebhookConfigServiceId;
use EonX\EasyWebhook\Laravel\EasyWebhookServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Contracts\Http\Kernel as HttpKernelInterface;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Bootstrap\RegisterProviders;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Queue\Queue;
use Illuminate\Support\Facades\Facade;
use Monolog\Handler\TestHandler;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractLaravelTestCase extends AbstractUnitTestCase
{
    private const array CONFIG = [
        'cache.default' => 'array',
        'database.connections.sqlite.database' => ':memory:',
        'database.default' => 'sqlite',
        'easy-error-handler.bugsnag.enabled' => false,
        'easy-http-client.decorate_easy_webhook_client' => true,
        'easy-http-client.easy_bugsnag.enabled' => false,
        'easy-http-client.psr_logger.enabled' => false,
        'easy-logging.stream_handler' => false,
        'easy-webhook.send_async' => false,
        'logging.default' => 'null',
        'queue.default' => 'database',
        'queue.failed.driver' => 'null',
    ];

    private const array PROVIDERS = [
        EasyErrorHandlerServiceProvider::class,
        EasyEventDispatcherServiceProvider::class,
        EasyHttpClientServiceProvider::class,
        EasyLockServiceProvider::class,
        EasyLoggingServiceProvider::class,
        EasyRandomServiceProvider::class,
        EasyRequestIdServiceProvider::class,
        EasyUtilsServiceProvider::class,
        EasyWebhookServiceProvider::class,
    ];

    protected TestHandler $logHandler;

    private ?Application $app = null;

    private string $timezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->timezone = \date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        HandleExceptions::flushState($this);
        RegisterProviders::flushState();
        RouteServiceProvider::loadRoutesUsing(null);
        Queue::createPayloadUsing(null);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication(null);
        Container::setInstance();
        \date_default_timezone_set($this->timezone);

        parent::tearDown();
    }

    /**
     * @param class-string[]|null $middleware
     * @param class-string<\Illuminate\Support\ServiceProvider>[]|null $excludedProviders
     */
    protected function getApplication(
        ?array $config = null,
        ?array $middleware = null,
        ?array $excludedProviders = null,
    ): Application {
        if ($this->app !== null) {
            return $this->app;
        }

        $basePath = __DIR__ . '/../../../var/laravel';
        new Filesystem()
            ->mkdir([$basePath . '/bootstrap/cache', $basePath . '/storage']);

        $app = Application::configure($basePath)
            ->withProviders(\array_diff(self::PROVIDERS, $excludedProviders ?? []), false)
            ->withRouting(using: $this->registerRoutes(...))
            ->withMiddleware(static fn(Middleware $configurator): Middleware => $configurator->append(
                $middleware ?? []
            ))
            ->withExceptions()
            ->create();
        $this->app = $app;
        $app->afterBootstrapping(
            LoadConfiguration::class,
            static fn(Application $app) => $app->make('config')
                ->set([...self::CONFIG, ...$config ?? []])
        );
        $app->afterBootstrapping(HandleExceptions::class, static fn(): bool => \restore_error_handler());
        $app->make(HttpKernelInterface::class)
            ->bootstrap();

        $app->singleton(
            EasyWebhookConfigServiceId::HttpClient->value,
            static fn(): MockHttpClient => new MockHttpClient(new TestResponseFactory())
        );

        $this->logHandler = new TestHandler();
        /** @var \Monolog\Logger $logger */
        $logger = $app->make(LoggerInterface::class);
        $logger->pushHandler($this->logHandler);

        $this->createJobsTable($app);

        return $app;
    }

    protected function handleRequest(string $uri, ?array $headers = null): Response
    {
        $request = Request::create($uri);
        $request->headers->add($headers ?? []);

        return $this->getApplication()
            ->make(HttpKernelInterface::class)
            ->handle($request);
    }

    private function createJobsTable(Application $app): void
    {
        $app->make('db')
            ->connection()
            ->getSchemaBuilder()
            ->create('jobs', static function (Blueprint $table): void {
                $table->id();
                $table->string('queue');
                $table->text('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')
                    ->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
    }

    private function registerRoutes(): void
    {
        /** @var \Illuminate\Foundation\Application $app */
        $app = $this->app;
        $router = $app->make('router');

        $router->get(
            '/request-id',
            static fn(Request $request, RequestIdProviderInterface $requestIdProvider): array => [
                'correlation_id' => $requestIdProvider->getCorrelationId(),
                'correlation_id_header' => $request->headers->get('X-CORRELATION-ID'),
                'request_id' => $requestIdProvider->getRequestId(),
                'request_id_header' => $request->headers->get('X-REQUEST-ID'),
            ]
        );

        $router->get('/failure', static fn(): never => throw new RuntimeException('Some failure.'));
    }
}
