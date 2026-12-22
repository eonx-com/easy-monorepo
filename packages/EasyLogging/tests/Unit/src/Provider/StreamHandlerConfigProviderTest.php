<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Provider;

use EonX\EasyLogging\Factory\LoggerFactory;
use EonX\EasyLogging\Provider\StreamHandlerConfigProvider;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use InvalidArgumentException;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;

final class StreamHandlerConfigProviderTest extends AbstractUnitTestCase
{
    /**
     * @see testItWritesToStreamForConfiguredChannels
     */
    public static function provideItWritesToStreamForConfiguredChannelsData(): iterable
    {
        yield 'Every channel except "event" by default' => [
            'channels' => null,
            'exceptChannels' => null,
            'expectedChannels' => ['app', 'other'],
        ];
        yield 'Channels' => [
            'channels' => ['event'],
            'exceptChannels' => null,
            'expectedChannels' => ['event'],
        ];
        yield 'Except channels replace the default ones' => [
            'channels' => null,
            'exceptChannels' => ['app'],
            'expectedChannels' => ['event', 'other'],
        ];
    }

    public function testItThrowsExceptionWhenStreamIsClosed(): void
    {
        /** @var resource $stream */
        $stream = \fopen('php://memory', 'rw+');
        \fclose($stream);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Stream must be "null", "string" or "resource", "resource (closed)" given');

        new StreamHandlerConfigProvider($stream);
    }

    public function testItUsesDefaults(): void
    {
        $sut = new StreamHandlerConfigProvider();

        $handlerConfigs = [...$sut->handlers()];

        self::assertCount(1, $handlerConfigs);
        self::assertSame(0, $handlerConfigs[0]->getPriority());
        $handler = $handlerConfigs[0]->handler();
        self::assertInstanceOf(StreamHandler::class, $handler);
        self::assertSame('php://stdout', $handler->getUrl());
        self::assertSame(Level::Debug, $handler->getLevel());
    }

    public function testItUsesPriority(): void
    {
        $sut = new StreamHandlerConfigProvider(priority: 10);

        $handlerConfigs = [...$sut->handlers()];

        self::assertSame(10, $handlerConfigs[0]->getPriority());
    }

    public function testItWritesFromLevelToFile(): void
    {
        $file = (string) \tempnam(\sys_get_temp_dir(), 'easy-logging');
        $loggerFactory = new LoggerFactory();
        $loggerFactory->setHandlerConfigProviders([new StreamHandlerConfigProvider($file, Level::Warning)]);
        $logger = $loggerFactory->create();

        $logger->info('some-info');
        $logger->warning('some-warning');

        $contents = (string) \file_get_contents($file);
        \unlink($file);
        self::assertStringNotContainsString('some-info', $contents);
        self::assertStringContainsString('app.WARNING: some-warning', $contents);
    }

    /**
     * @param string[]|null $channels
     * @param string[]|null $exceptChannels
     * @param string[] $expectedChannels
     */
    #[DataProvider('provideItWritesToStreamForConfiguredChannelsData')]
    public function testItWritesToStreamForConfiguredChannels(
        ?array $channels,
        ?array $exceptChannels,
        array $expectedChannels,
    ): void {
        /** @var resource $stream */
        $stream = \fopen('php://memory', 'rw+');
        $loggerFactory = new LoggerFactory();
        $loggerFactory->setHandlerConfigProviders([
            new StreamHandlerConfigProvider($stream, channels: $channels, exceptChannels: $exceptChannels),
        ]);

        foreach (['app', 'event', 'other'] as $channel) {
            $loggerFactory->create($channel)
                ->info('some-message');
        }

        $contents = (string) \stream_get_contents($stream, offset: 0);
        \preg_match_all('/(\w+)\.INFO: some-message/', $contents, $matches);
        self::assertSame($expectedChannels, $matches[1]);
    }
}
