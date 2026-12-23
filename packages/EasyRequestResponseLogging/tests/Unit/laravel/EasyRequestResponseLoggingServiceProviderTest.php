<?php
declare(strict_types=1);

namespace EonX\EasyRequestResponseLogging\Tests\Unit\Laravel;

use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use EonX\EasyRandom\Laravel\EasyRandomServiceProvider;
use EonX\EasyRequestId\Laravel\EasyRequestIdServiceProvider;
use EonX\EasyRequestResponseLogging\Bundle\Enum\BundleParam;
use EonX\EasyRequestResponseLogging\Bundle\Enum\ConfigServiceId;
use EonX\EasyRequestResponseLogging\Common\Logger\RequestResponseLogger;
use EonX\EasyRequestResponseLogging\Laravel\EasyRequestResponseLoggingServiceProvider;
use EonX\EasyRequestResponseLogging\Laravel\Middleware\RequestResponseLoggingMiddleware;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use Illuminate\Contracts\Http\Kernel as HttpKernelInterface;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Http\Middleware\TrimStrings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

final class EasyRequestResponseLoggingServiceProviderTest extends AbstractLaravelTestCase
{
    public function testBootSucceedsWhenHttpKernelDoesNotSupportGlobalMiddleware(): void
    {
        $app = $this->createApplication();
        $kernel = new readonly class ($app) implements HttpKernelInterface {
            public function __construct(
                private Application $app,
            ) {}

            public function bootstrap(): void {}

            public function getApplication(): Application
            {
                return $this->app;
            }

            public function handle($request): Response
            {
                return new Response();
            }

            public function terminate($request, $response): void {}
        };
        $app->instance(HttpKernelInterface::class, $kernel);

        $app->boot();

        self::assertTrue($app->isBooted());
        self::assertSame($kernel, $app->make(HttpKernelInterface::class));
    }

    public function testBootSucceedsWhenHttpKernelIsNotBound(): void
    {
        $app = $this->createApplication();
        $app->offsetUnset(HttpKernelInterface::class);

        $app->boot();

        self::assertTrue($app->isBooted());
        self::assertFalse($app->bound(HttpKernelInterface::class));
    }

    public function testBootThrowsExceptionWhenEasyRequestIdServiceProviderIsNotRegistered(): void
    {
        $app = $this->createApplication(providers: [EasyUtilsServiceProvider::class]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('EasyRequestIdServiceProvider is not registered.');

        $app->boot();
    }

    public function testBootThrowsExceptionWhenSensitiveDataSanitizerIsDisabled(): void
    {
        $app = $this->createApplication(
            config: [
                'easy-utils.sensitive_data.enabled' => false,
            ]
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('SensitiveDataSanitizerInterface is not registered');

        $app->boot();
    }

    public function testConfigIsPublished(): void
    {
        $app = $this->createApplication();
        $app->boot();

        $paths = ServiceProvider::pathsToPublish(EasyRequestResponseLoggingServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-request-response-logging.php')], \array_values($paths));
        self::assertFileExists((string) \array_key_first($paths));
    }

    public function testDefaultConfig(): void
    {
        $app = $this->createLaravelApplication();
        $app->register(EasyRequestResponseLoggingServiceProvider::class);

        self::assertSame(
            [
                'enabled' => false,
                'do_not_log_paths' => ['/ping'],
                'log_request_body' => true,
                'log_response_body' => true,
                'max_body_size' => 32768,
                'max_raw_body_size' => 1048576,
            ],
            $app->make('config')
                ->get('easy-request-response-logging')
        );
    }

    public function testMiddlewareIsNotRegisteredByDefault(): void
    {
        $app = $this->createLaravelApplication();
        $app->register(EasyRequestResponseLoggingServiceProvider::class);
        $app->boot();

        self::assertFalse($app->bound(RequestResponseLogger::class));
        self::assertFalse($app->bound(RequestResponseLoggingMiddleware::class));
    }

    public function testMiddlewareIsRegisteredBeforeOtherGlobalMiddleware(): void
    {
        $app = $this->createApplication();
        /** @var \Illuminate\Foundation\Http\Kernel $kernel */
        $kernel = $app->make(HttpKernelInterface::class);
        $kernel->pushMiddleware(TrimStrings::class);

        $app->boot();

        self::assertSame(
            [RequestResponseLoggingMiddleware::class, TrimStrings::class],
            $kernel->getGlobalMiddleware()
        );
    }

    public function testMiddlewareIsRegisteredWhenEnabled(): void
    {
        $app = $this->createApplication();
        $app->boot();

        self::assertInstanceOf(RequestResponseLogger::class, $app->make(RequestResponseLogger::class));
        self::assertInstanceOf(
            RequestResponseLoggingMiddleware::class,
            $app->make(RequestResponseLoggingMiddleware::class)
        );
    }

    public function testUsesDefaultLoggerWhenEasyLoggingServiceProviderIsNotRegistered(): void
    {
        $logHandler = new TestHandler();
        $app = $this->createLaravelApplication();
        $app->instance(LoggerInterface::class, new Logger('default', [$logHandler]));
        $app->make('config')
            ->set('easy-request-response-logging.enabled', true);
        $app->register(EasyRandomServiceProvider::class);
        $app->register(EasyRequestIdServiceProvider::class);
        $app->register(EasyUtilsServiceProvider::class);
        $app->register(EasyRequestResponseLoggingServiceProvider::class);
        $app->make('router')
            ->get('/some-path', static fn(): JsonResponse => new JsonResponse([]));

        $this->handle($app, Request::create('/some-path'));

        $records = $logHandler->getRecords();
        self::assertCount(1, $records);
        self::assertSame('default', $records[0]->channel);
        self::assertSame('Request: "GET /some-path" -> 200', $records[0]->message);
    }

    public function testUsesEasyLoggingLoggerWhenEasyLoggingServiceProviderIsRegistered(): void
    {
        $app = $this->createLaravelApplication();
        $app->make('config')
            ->set('easy-request-response-logging.enabled', true);
        $app->register(EasyLoggingServiceProvider::class);
        $app->register(EasyRandomServiceProvider::class);
        $app->register(EasyRequestIdServiceProvider::class);
        $app->register(EasyUtilsServiceProvider::class);
        $app->register(EasyRequestResponseLoggingServiceProvider::class);

        $logger = $app->make(ConfigServiceId::Logger->value);

        self::assertInstanceOf(Logger::class, $logger);
        self::assertSame(BundleParam::LogChannel->value, $logger->getName());
    }
}
