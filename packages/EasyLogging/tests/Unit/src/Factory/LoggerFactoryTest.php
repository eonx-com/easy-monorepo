<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Factory;

use EonX\EasyLogging\Config\HandlerConfig;
use EonX\EasyLogging\Config\ProcessorConfig;
use EonX\EasyLogging\Factory\LoggerFactory;
use EonX\EasyLogging\Logger\LazyLogger;
use EonX\EasyLogging\Processor\WrappingProcessor;
use EonX\EasyLogging\Provider\ArrayHandlerConfigProvider;
use EonX\EasyLogging\Tests\Stub\Configurator\HandlerLoggerConfiguratorStub;
use EonX\EasyLogging\Tests\Stub\Logger\CustomLoggerStub;
use EonX\EasyLogging\Tests\Stub\Provider\ProcessorConfigProviderStub;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\NullHandler;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;

final class LoggerFactoryTest extends AbstractUnitTestCase
{
    /**
     * @see testItUsesHandlersOfChannel
     * @see testItUsesLoggerConfiguratorsOfChannel
     * @see testItUsesProcessorsOfChannel
     */
    public static function provideChannelsData(): iterable
    {
        yield 'No channels' => [
            'channels' => null,
            'exceptChannels' => null,
            'expectedChannels' => ['first', 'second'],
        ];
        yield 'Channels' => [
            'channels' => ['first'],
            'exceptChannels' => null,
            'expectedChannels' => ['first'],
        ];
        yield 'Empty channels' => [
            'channels' => [],
            'exceptChannels' => null,
            'expectedChannels' => [],
        ];
        yield 'Except channels' => [
            'channels' => null,
            'exceptChannels' => ['first'],
            'expectedChannels' => ['second'],
        ];
        yield 'Channels win over except channels' => [
            'channels' => ['first'],
            'exceptChannels' => ['first'],
            'expectedChannels' => ['first'],
        ];
    }

    public function testCreateDefaultEmptyLogger(): void
    {
        $loggerFactory = new LoggerFactory();

        /** @var \Monolog\Logger $logger */
        $logger = $loggerFactory->create();

        self::assertEquals('app', $logger->getName());
        self::assertInstanceOf(NullHandler::class, $logger->getHandlers()[0]);
    }

    public function testItCreatesLazyLoggerForEachLazyChannel(): void
    {
        $sut = new LoggerFactory(lazyLoggers: ['first', 'second']);

        $firstLogger = $sut->create('first');
        $firstLogger->info('some-message');

        self::assertInstanceOf(LazyLogger::class, $firstLogger);
        self::assertInstanceOf(LazyLogger::class, $sut->create('second'));
    }

    public function testItCreatesLazyLoggerUntilFirstUse(): void
    {
        $handler = new TestHandler();
        $sut = new LoggerFactory(lazyLoggers: ['some-channel']);

        $lazyLogger = $sut->create('some-channel');
        $sut->setHandlerConfigProviders([new ArrayHandlerConfigProvider([HandlerConfig::create($handler)])]);
        $lazyLogger->info('some-message');

        self::assertInstanceOf(LazyLogger::class, $lazyLogger);
        self::assertTrue($handler->hasInfo('some-message'));
        self::assertSame($lazyLogger->getLogger(), $sut->create('some-channel'));
    }

    public function testItCreatesLoggerOncePerChannel(): void
    {
        $sut = new LoggerFactory();

        $logger = $sut->create('some-channel');

        self::assertSame($logger, $sut->create('some-channel'));
        self::assertNotSame($logger, $sut->create('some-other-channel'));
    }

    public function testItCreatesLoggerWithCustomClassAndDefaultChannel(): void
    {
        $sut = new LoggerFactory('some-channel', CustomLoggerStub::class);

        $result = $sut->create();

        self::assertInstanceOf(CustomLoggerStub::class, $result);
        self::assertSame('some-channel', $result->name);
    }

    public function testItKeepsProcessorsWhenProvidersAreNull(): void
    {
        $handler = new TestHandler();
        $sut = new LoggerFactory();
        $sut->setHandlerConfigProviders([new ArrayHandlerConfigProvider([HandlerConfig::create($handler)])]);
        $sut->setProcessorConfigProviders([
            new ProcessorConfigProviderStub([ProcessorConfig::create(self::createExtraProcessor('some-value'))]),
        ]);

        $sut->setProcessorConfigProviders();
        $sut->create()
            ->info('some-message');

        $record = $handler->getRecords()[0];
        self::assertSame([
            'some-key' => ['some-value'],
        ], $record->extra);
    }

    public function testItUsesHandlerWithLowerPriorityFirst(): void
    {
        $lowPriorityHandler = new TestHandler();
        $defaultPriorityHandler = new TestHandler();
        $highPriorityHandler = new TestHandler();
        $highPriorityHandlerConfig = HandlerConfig::create($highPriorityHandler);
        $highPriorityHandlerConfig->priority(10);
        $lowPriorityHandlerConfig = HandlerConfig::create($lowPriorityHandler);
        $lowPriorityHandlerConfig->priority(-10);
        $sut = new LoggerFactory();
        $sut->setHandlerConfigProviders([
            new ArrayHandlerConfigProvider([
                $highPriorityHandlerConfig,
                HandlerConfig::create($defaultPriorityHandler),
            ]),
            new ArrayHandlerConfigProvider([$lowPriorityHandlerConfig]),
        ]);

        /** @var \Monolog\Logger $result */
        $result = $sut->create();

        self::assertSame(
            [$lowPriorityHandler, $defaultPriorityHandler, $highPriorityHandler],
            $result->getHandlers()
        );
    }

    /**
     * @param string[]|null $channels
     * @param string[]|null $exceptChannels
     * @param string[] $expectedChannels
     */
    #[DataProvider('provideChannelsData')]
    public function testItUsesHandlersOfChannel(
        ?array $channels,
        ?array $exceptChannels,
        array $expectedChannels,
    ): void {
        $handler = new TestHandler();
        $handlerConfig = HandlerConfig::create($handler);
        $handlerConfig->channels($channels)
            ->exceptChannels($exceptChannels);
        $sut = new LoggerFactory();
        $sut->setHandlerConfigProviders([new ArrayHandlerConfigProvider([$handlerConfig])]);

        foreach (['first', 'second'] as $channel) {
            $sut->create($channel)
                ->info('some-message');
        }

        self::assertSame($expectedChannels, self::getChannels($handler->getRecords()));
    }

    public function testItUsesLoggerConfiguratorWithLowerPriorityFirst(): void
    {
        $defaultPriorityHandler = new TestHandler();
        $highPriorityHandler = new TestHandler();
        $highPriorityConfigurator = new HandlerLoggerConfiguratorStub($highPriorityHandler);
        $highPriorityConfigurator->priority(10);
        $sut = new LoggerFactory();
        $sut->setLoggerConfigurators([
            $highPriorityConfigurator,
            new HandlerLoggerConfiguratorStub($defaultPriorityHandler),
        ]);

        /** @var \Monolog\Logger $result */
        $result = $sut->create();

        self::assertSame([$highPriorityHandler], $result->getHandlers());
    }

    /**
     * @param string[]|null $channels
     * @param string[]|null $exceptChannels
     * @param string[] $expectedChannels
     */
    #[DataProvider('provideChannelsData')]
    public function testItUsesLoggerConfiguratorsOfChannel(
        ?array $channels,
        ?array $exceptChannels,
        array $expectedChannels,
    ): void {
        $handler = new TestHandler();
        $loggerConfigurator = new HandlerLoggerConfiguratorStub($handler);
        $loggerConfigurator->channels($channels)
            ->exceptChannels($exceptChannels);
        $sut = new LoggerFactory();
        $sut->setLoggerConfigurators([$loggerConfigurator]);

        foreach (['first', 'second'] as $channel) {
            $sut->create($channel)
                ->info('some-message');
        }

        self::assertSame($expectedChannels, self::getChannels($handler->getRecords()));
    }

    public function testItUsesProcessorWithLowerPriorityFirst(): void
    {
        $handler = new TestHandler();
        $highPriorityProcessorConfig = ProcessorConfig::create(self::createExtraProcessor('some-high-priority'));
        $highPriorityProcessorConfig->priority(10);
        $sut = new LoggerFactory();
        $sut->setHandlerConfigProviders([new ArrayHandlerConfigProvider([HandlerConfig::create($handler)])]);
        $sut->setProcessorConfigProviders([
            new ProcessorConfigProviderStub([
                $highPriorityProcessorConfig,
                ProcessorConfig::create(self::createExtraProcessor('some-default-priority')),
            ]),
        ]);

        $sut->create()
            ->info('some-message');

        $record = $handler->getRecords()[0];
        self::assertSame([
            'some-key' => ['some-default-priority', 'some-high-priority'],
        ], $record->extra);
    }

    /**
     * @param string[]|null $channels
     * @param string[]|null $exceptChannels
     * @param string[] $expectedChannels
     */
    #[DataProvider('provideChannelsData')]
    public function testItUsesProcessorsOfChannel(
        ?array $channels,
        ?array $exceptChannels,
        array $expectedChannels,
    ): void {
        $handler = new TestHandler();
        $processorConfig = ProcessorConfig::create(self::createExtraProcessor('some-value'));
        $processorConfig->channels($channels)
            ->exceptChannels($exceptChannels);
        $sut = new LoggerFactory();
        $sut->setHandlerConfigProviders([new ArrayHandlerConfigProvider([HandlerConfig::create($handler)])]);
        $sut->setProcessorConfigProviders([new ProcessorConfigProviderStub([$processorConfig])]);

        foreach (['first', 'second'] as $channel) {
            $sut->create($channel)
                ->info('some-message');
        }

        $processedRecords = \array_filter(
            $handler->getRecords(),
            static fn(LogRecord $record): bool => $record->extra !== []
        );
        self::assertSame($expectedChannels, self::getChannels($processedRecords));
    }

    private static function createExtraProcessor(string $value): WrappingProcessor
    {
        return WrappingProcessor::wrap(static function (LogRecord $record) use ($value): LogRecord {
            $record->extra['some-key'] = [...(array) ($record->extra['some-key'] ?? []), $value];

            return $record;
        });
    }

    /**
     * @param \Monolog\LogRecord[] $records
     *
     * @return string[]
     */
    private static function getChannels(array $records): array
    {
        return \array_values(\array_map(static fn(LogRecord $record): string => $record->channel, $records));
    }
}
