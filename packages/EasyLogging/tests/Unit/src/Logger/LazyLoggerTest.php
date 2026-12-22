<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Logger;

use EonX\EasyLogging\Config\HandlerConfig;
use EonX\EasyLogging\Factory\LoggerFactory;
use EonX\EasyLogging\Logger\LazyLogger;
use EonX\EasyLogging\Provider\ArrayHandlerConfigProvider;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use PHPUnit\Framework\Attributes\DataProvider;

final class LazyLoggerTest extends AbstractUnitTestCase
{
    /**
     * @see testItLogsWithLevelOfMethod
     */
    public static function provideItLogsWithLevelOfMethodData(): iterable
    {
        yield 'alert' => ['alert', Level::Alert];
        yield 'critical' => ['critical', Level::Critical];
        yield 'debug' => ['debug', Level::Debug];
        yield 'emergency' => ['emergency', Level::Emergency];
        yield 'error' => ['error', Level::Error];
        yield 'info' => ['info', Level::Info];
        yield 'notice' => ['notice', Level::Notice];
        yield 'warning' => ['warning', Level::Warning];
    }

    public function testItKeepsLoggingAfterReset(): void
    {
        $handler = new TestHandler();
        $sut = self::createLazyLogger($handler);
        $sut->info('some-message-before-reset');

        $sut->reset();
        $sut->info('some-message-after-reset');

        self::assertTrue($handler->hasInfo('some-message-after-reset'));
    }

    #[DataProvider('provideItLogsWithLevelOfMethodData')]
    public function testItLogsWithLevelOfMethod(string $method, Level $expectedLevel): void
    {
        $handler = new TestHandler();
        $sut = self::createLazyLogger($handler);

        $sut->{$method}('some-message', [
            'some-key' => 'some-value',
        ]);
        $sut->{$method}('some-message-without-context');

        $records = $handler->getRecords();
        self::assertCount(2, $records);
        self::assertSame('some-channel', $records[0]->channel);
        self::assertSame($expectedLevel, $records[0]->level);
        self::assertSame('some-message', $records[0]->message);
        self::assertSame([
            'some-key' => 'some-value',
        ], $records[0]->context);
        self::assertSame($expectedLevel, $records[1]->level);
        self::assertSame('some-message-without-context', $records[1]->message);
        self::assertSame([], $records[1]->context);
    }

    public function testItLogsWithPassedLevel(): void
    {
        $handler = new TestHandler();
        $sut = self::createLazyLogger($handler);

        $sut->log('error', 'some-message', [
            'some-key' => 'some-value',
        ]);
        $sut->log(Level::Notice, 'some-message-without-context');

        $records = $handler->getRecords();
        self::assertCount(2, $records);
        self::assertSame(Level::Error, $records[0]->level);
        self::assertSame('some-message', $records[0]->message);
        self::assertSame([
            'some-key' => 'some-value',
        ], $records[0]->context);
        self::assertSame(Level::Notice, $records[1]->level);
        self::assertSame('some-message-without-context', $records[1]->message);
        self::assertSame([], $records[1]->context);
    }

    public function testItUsesLoggerOfFactory(): void
    {
        $loggerFactory = new LoggerFactory();
        $sut = new LazyLogger($loggerFactory, 'some-channel');

        $result = $sut->getLogger();

        self::assertSame($loggerFactory->create('some-channel'), $result);
        self::assertSame($result, $sut->getLogger());
    }

    private static function createLazyLogger(TestHandler $handler): LazyLogger
    {
        $loggerFactory = new LoggerFactory();
        $loggerFactory->setHandlerConfigProviders([
            new ArrayHandlerConfigProvider([HandlerConfig::create($handler)]),
        ]);

        return new LazyLogger($loggerFactory, 'some-channel');
    }
}
