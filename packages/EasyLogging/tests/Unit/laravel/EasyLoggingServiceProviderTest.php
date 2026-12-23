<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Laravel;

use EonX\EasyLogging\Bundle\Enum\BundleParam;
use EonX\EasyLogging\Bundle\Enum\ConfigTag;
use EonX\EasyLogging\Config\HandlerConfig;
use EonX\EasyLogging\Config\ProcessorConfig;
use EonX\EasyLogging\Factory\LoggerFactoryInterface;
use EonX\EasyLogging\Laravel\EasyLoggingServiceProvider;
use EonX\EasyLogging\Logger\LazyLogger;
use EonX\EasyLogging\Processor\SensitiveDataSanitizerProcessor;
use EonX\EasyLogging\Provider\ArrayHandlerConfigProvider;
use EonX\EasyLogging\Tests\Stub\Configurator\HandlerLoggerConfiguratorStub;
use EonX\EasyLogging\Tests\Stub\Processor\SensitiveExtraProcessorStub;
use EonX\EasyLogging\Tests\Stub\Provider\ProcessorConfigProviderStub;
use Illuminate\Foundation\Application;
use Illuminate\Log\LogManager;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Monolog\Handler\NullHandler;
use Monolog\Handler\StreamHandler;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;

final class EasyLoggingServiceProviderTest extends AbstractLaravelTestCase
{
    /**
     * @see testChannelParameterOnMake
     */
    public static function provideChannelParameterOnMakeData(): iterable
    {
        yield 'Default' => [null];
        yield 'App' => ['app'];
        yield 'Custom' => ['custom'];
    }

    #[DataProvider('provideChannelParameterOnMakeData')]
    public function testChannelParameterOnMake(?string $channel): void
    {
        /** @var \Monolog\Logger $logger */
        $logger = $this->getApp()
            ->make(LoggerInterface::class, [BundleParam::KeyChannel->value => $channel]);

        self::assertSame($channel ?? 'app', $logger->getName());
    }

    public function testDefaultLoggerNotOverriddenBecauseOfConfig(): void
    {
        $app = $this->getApp([
            'easy-logging.override_default_logger' => false,
        ]);

        self::assertInstanceOf(LogManager::class, $app->get(LoggerInterface::class));
    }

    public function testItMasksSensitiveDataAfterOtherProcessors(): void
    {
        $handler = new TestHandler();
        $processorConfig = ProcessorConfig::create(new SensitiveExtraProcessorStub());
        $processorConfig->priority(10);
        $app = $this->getApp();
        self::tagInstance(
            $app,
            new ArrayHandlerConfigProvider([HandlerConfig::create($handler)]),
            ConfigTag::HandlerConfigProvider
        );
        self::tagInstance(
            $app,
            new ProcessorConfigProviderStub([$processorConfig]),
            ConfigTag::ProcessorConfigProvider
        );

        $app->get(LoggerInterface::class)
            ->warning('some-message', [
                'password' => 'some-context-secret',
                'some-key' => 'some-value',
            ]);

        $record = $handler->getRecords()[0];
        self::assertSame([
            'password' => '*REDACTED*',
            'some-key' => 'some-value',
        ], $record->context);
        self::assertSame([
            'password' => '*REDACTED*',
        ], $record->extra);
    }

    public function testItPublishesConfig(): void
    {
        $app = $this->getApp();

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-logging.php' => $app->basePath('config/easy-logging.php'),
            ],
            ServiceProvider::pathsToPublish(EasyLoggingServiceProvider::class)
        );
    }

    public function testItUsesDefaultChannelOfConfig(): void
    {
        $app = $this->getApp([
            'easy-logging.default_channel' => 'some-channel',
        ]);

        /** @var \Monolog\Logger $logger */
        $logger = $app->get(LoggerInterface::class);
        /** @var \Monolog\Logger $factoryLogger */
        $factoryLogger = $app->get(LoggerFactoryInterface::class)
            ->create();

        self::assertSame('some-channel', $logger->getName());
        self::assertSame('some-channel', $factoryLogger->getName());
    }

    public function testItUsesTaggedHandlersInsteadOfDefaultStreamHandler(): void
    {
        $firstHandler = new TestHandler();
        $secondHandler = new TestHandler();
        $app = $this->getApp();
        self::tagInstance(
            $app,
            new ArrayHandlerConfigProvider([HandlerConfig::create($firstHandler)]),
            ConfigTag::HandlerConfigProvider
        );
        self::tagInstance(
            $app,
            new ArrayHandlerConfigProvider([HandlerConfig::create($secondHandler)]),
            ConfigTag::HandlerConfigProvider
        );

        self::assertSame([$firstHandler, $secondHandler], self::getDefaultChannelHandlers($app));
    }

    public function testItUsesTaggedLoggerConfigurators(): void
    {
        $handler = new TestHandler();
        $app = $this->getApp();
        self::tagInstance($app, new HandlerLoggerConfiguratorStub($handler), ConfigTag::LoggerConfigurator);

        self::assertSame([$handler], self::getDefaultChannelHandlers($app));
    }

    public function testLazyLogger(): void
    {
        $app = $this->getApp([
            'easy-logging.lazy_loggers' => ['lazy'],
        ]);

        $loggerFactory = $app->get(LoggerFactoryInterface::class);

        self::assertInstanceOf(LazyLogger::class, $loggerFactory->create('lazy'));
        self::assertNotInstanceOf(LazyLogger::class, $loggerFactory->create('any'));
    }

    public function testLazyLoggersWildcard(): void
    {
        $app = $this->getApp([
            'easy-logging.lazy_loggers' => ['*'],
        ]);

        $loggerFactory = $app->get(LoggerFactoryInterface::class);

        self::assertInstanceOf(LazyLogger::class, $loggerFactory->create('any'));
    }

    public function testSanity(): void
    {
        $app = $this->getApp();

        self::assertInstanceOf(LoggerFactoryInterface::class, $app->get(LoggerFactoryInterface::class));
        self::assertInstanceOf(LoggerInterface::class, $app->get(LoggerInterface::class));
        self::assertInstanceOf(LoggerInterface::class, $app->get('logger'));
    }

    public function testSensitiveDataSanitizerCanBeDisabled(): void
    {
        $app = $this->getApp([
            'easy-logging.sensitive_data_sanitizer' => [
                'enabled' => false,
            ],
        ]);

        self::assertFalse($app->bound(SensitiveDataSanitizerProcessor::class));
    }

    public function testSensitiveDataSanitizerIsRegisteredByDefault(): void
    {
        self::assertTrue($this->getApp()->bound(SensitiveDataSanitizerProcessor::class));
    }

    public function testSensitiveDataSanitizerProcessorIsAttachedToLogger(): void
    {
        $app = $this->getApp();

        /** @var \Monolog\Logger $logger */
        $logger = $app->get(LoggerInterface::class);

        self::assertTrue($this->hasSensitiveDataSanitizerProcessor($logger->getProcessors()));
    }

    public function testSensitiveDataSanitizerProcessorIsAttachedWhenDefaultLoggerNotOverridden(): void
    {
        $app = $this->getApp(
            ['easy-logging.override_default_logger' => false]
        );

        /** @var \Monolog\Logger $logger */
        $logger = $app->get(LoggerFactoryInterface::class)
            ->create('app');

        self::assertTrue($this->hasSensitiveDataSanitizerProcessor($logger->getProcessors()));
    }

    public function testStreamHandlerDisabled(): void
    {
        $app = $this->getApp([
            'easy-logging.stream_handler' => [
                'enabled' => false,
            ],
        ]);

        $handlers = self::getDefaultChannelHandlers($app);

        self::assertCount(1, $handlers);
        self::assertInstanceOf(NullHandler::class, $handlers[0]);
    }

    public function testStreamHandlerDisabledWithBooleanShorthand(): void
    {
        $app = $this->getApp([
            'easy-logging.stream_handler' => false,
        ]);

        $handlers = self::getDefaultChannelHandlers($app);

        self::assertCount(1, $handlers);
        self::assertInstanceOf(NullHandler::class, $handlers[0]);
    }

    public function testStreamHandlerEnabledByDefault(): void
    {
        $handlers = self::getDefaultChannelHandlers($this->getApp());

        self::assertCount(1, $handlers);
        self::assertInstanceOf(StreamHandler::class, $handlers[0]);
        self::assertSame(Level::Debug, $handlers[0]->getLevel());
    }

    public function testStreamHandlerLevelAcceptsLevelName(): void
    {
        $app = $this->getApp([
            'easy-logging.stream_handler' => [
                'level' => 'warning',
            ],
        ]);

        $handlers = self::getDefaultChannelHandlers($app);

        self::assertInstanceOf(StreamHandler::class, $handlers[0]);
        self::assertSame(Level::Warning, $handlers[0]->getLevel());
    }

    public function testStreamHandlerStaysEnabledWhenOnlyLevelIsSet(): void
    {
        $app = $this->getApp([
            'easy-logging.stream_handler' => [
                'level' => Level::Error->value,
            ],
        ]);

        $handlers = self::getDefaultChannelHandlers($app);

        self::assertCount(1, $handlers);
        self::assertInstanceOf(StreamHandler::class, $handlers[0]);
        self::assertSame(Level::Error, $handlers[0]->getLevel());
    }

    public function testThrowsWhenSensitiveDataSanitizerIsNotAvailable(): void
    {
        $app = $this->getApp(null, []);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('eonx-com/easy-utils must be installed');

        $app->get(LoggerInterface::class);
    }

    /**
     * @return \Monolog\Handler\HandlerInterface[]
     */
    private static function getDefaultChannelHandlers(Application $app): array
    {
        /** @var \Monolog\Logger $logger */
        $logger = $app->get(LoggerFactoryInterface::class)
            ->create();

        return $logger->getHandlers();
    }

    private static function tagInstance(Application $app, object $instance, ConfigTag $tag): void
    {
        $id = \spl_object_hash($instance);
        $app->instance($id, $instance);
        $app->tag($id, [$tag->value]);
    }

    private function hasSensitiveDataSanitizerProcessor(array $processors): bool
    {
        return \array_any($processors, fn($processor): bool => $processor instanceof SensitiveDataSanitizerProcessor);
    }
}
