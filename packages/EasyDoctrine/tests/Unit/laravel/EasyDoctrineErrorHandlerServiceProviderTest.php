<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Laravel;

use EonX\EasyDoctrine\EntityEvent\Event\WrapInTransactionExceptionEvent;
use EonX\EasyDoctrine\Laravel\EasyDoctrineServiceProvider;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandler;
use EonX\EasyErrorHandler\Laravel\EasyErrorHandlerServiceProvider;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Translation\TranslationServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

final class EasyDoctrineErrorHandlerServiceProviderTest extends AbstractUnitTestCase
{
    /**
     * @see testItReportsWrapInTransactionExceptionWhenIntegrationIsEnabled
     */
    public static function provideEnabledConfigData(): iterable
    {
        yield 'No config' => [
            'config' => null,
        ];

        yield 'Enabled' => [
            'config' => [
                'easy_error_handler' => ['enabled' => true],
            ],
        ];
    }

    public function testItDoesNotReportWrapInTransactionExceptionWhenIntegrationIsDisabled(): void
    {
        $app = self::createApplication([
            'easy_error_handler' => ['enabled' => false],
        ]);

        $app->make('events')
            ->dispatch(new WrapInTransactionExceptionEvent(new RuntimeException('some-message')));

        self::assertSame([], self::getReportedErrors($app));
    }

    #[DataProvider('provideEnabledConfigData')]
    public function testItReportsWrapInTransactionExceptionWhenIntegrationIsEnabled(?array $config): void
    {
        $app = self::createApplication($config);
        $exception = new RuntimeException('some-message');

        $app->make('events')
            ->dispatch(new WrapInTransactionExceptionEvent($exception));

        self::assertSame([$exception], self::getReportedErrors($app));
    }

    public function testItReportsWrapInTransactionExceptionWithDefaultConfigFile(): void
    {
        $config = require __DIR__ . '/../../../laravel/config/easy-doctrine.php';
        $app = self::createApplication($config);
        $exception = new RuntimeException('some-message');

        $app->make('events')
            ->dispatch(new WrapInTransactionExceptionEvent($exception));

        self::assertSame([$exception], self::getReportedErrors($app));
    }

    private static function createApplication(?array $config): Application
    {
        $app = new Application(__DIR__);
        $app->instance('config', new ConfigRepository([
            'app' => [
                'fallback_locale' => 'en',
                'locale' => 'en',
            ],
            'easy-doctrine' => $config,
            'easy-error-handler' => [
                'bugsnag' => ['enabled' => false],
            ],
        ]));
        $app->instance(LoggerInterface::class, new NullLogger());
        $app->register(FilesystemServiceProvider::class);
        $app->register(TranslationServiceProvider::class);
        $app->register(EasyErrorHandlerServiceProvider::class);
        $app->register(EasyDoctrineServiceProvider::class);
        $app->extend(
            ErrorHandlerInterface::class,
            static fn(ErrorHandlerInterface $errorHandler): TraceableErrorHandler => new TraceableErrorHandler(
                $errorHandler
            )
        );
        $app->boot();

        return $app;
    }

    /**
     * @return \Throwable[]
     */
    private static function getReportedErrors(Application $app): array
    {
        $errorHandler = $app->make(ErrorHandlerInterface::class);
        self::assertInstanceOf(TraceableErrorHandler::class, $errorHandler);

        return $errorHandler->getReportedErrors();
    }
}
