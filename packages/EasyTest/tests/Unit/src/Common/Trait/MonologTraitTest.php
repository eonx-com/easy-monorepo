<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\Monolog\Processor\LogCollectorProcessor;
use EonX\EasyTest\Monolog\Trait\MonologTrait;
use EonX\EasyTest\Tests\Unit\AbstractSymfonyTestCase;
use Monolog\Level;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Psr\Log\LoggerInterface;

final class MonologTraitTest extends AbstractSymfonyTestCase
{
    use MonologTrait;

    /**
     * @see testAssertLoggerHasFails
     */
    public static function provideNotMatchingRecords(): iterable
    {
        yield 'another level' => [
            'level' => Level::Warning,
            'message' => 'some-message',
            'context' => null,
        ];

        yield 'another message' => [
            'level' => Level::Info,
            'message' => 'some',
            'context' => null,
        ];

        yield 'another context' => [
            'level' => Level::Info,
            'message' => 'some-message',
            'context' => [
                'foo' => 'baz',
            ],
        ];

        yield 'empty context' => [
            'level' => Level::Info,
            'message' => 'some-message',
            'context' => [],
        ];
    }

    #[DataProvider('provideNotMatchingRecords')]
    public function testAssertLoggerHasFails(Level $level, string $message, ?array $context): void
    {
        self::getService(LoggerInterface::class)->info('some-message', ['foo' => 'bar']);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches(\sprintf(
            '/^Log message not found\.\nLevel: %s\nMessage: %s\nContext: \n%s\nExisting records:\n.*"some-message"/s',
            $level->getName(),
            $message,
            \preg_quote((string) \json_encode($context, \JSON_PRETTY_PRINT), '/')
        ));

        self::assertLoggerHas($level, $message, $context);
    }

    #[TestWith(['assertLoggerHasInfo', 'info'])]
    #[TestWith(['assertLoggerHasWarning', 'warning'])]
    public function testAssertLoggerHasLevelFailsForAnotherContext(string $assertion, string $level): void
    {
        self::getService(LoggerInterface::class)->log($level, 'some-message', ['foo' => 'bar']);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Log message not found.');

        self::{$assertion}('some-message', ['foo' => 'baz']);
    }

    public function testAssertLoggerHasRecordMatchesRegularExpressionFails(): void
    {
        self::getService(LoggerInterface::class)->info('some-message');

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('No log record message matches the "/another-.+/" pattern.');

        self::assertLoggerHasRecordMatchesRegularExpression('/another-.+/');
    }

    public function testAssertLoggerHasRecordMatchesRegularExpressionSucceeds(): void
    {
        $logger = self::getService(LoggerInterface::class);
        $logger->info('some-message');
        $logger->debug('another-message');

        self::assertLoggerHasRecordMatchesRegularExpression('/^another-.+/');
        self::assertCount(2, LogCollectorProcessor::getRecords());
    }

    public function testAssertLoggerHasSucceeds(): void
    {
        $logger = self::getService(LoggerInterface::class);
        $logger->info('some-info');
        $logger->info('some-info', ['foo' => 'bar']);
        $logger->warning('some-warning', ['foo' => 'baz']);
        $logger->error('some-error');

        self::assertLoggerHas(Level::Error, 'some-error');
        self::assertLoggerHas(Level::Error, 'some-error', []);
        self::assertLoggerHasInfo('some-info');
        self::assertLoggerHasInfo('some-info', ['foo' => 'bar']);
        self::assertLoggerHasWarning('some-warning');
        self::assertLoggerHasWarning('some-warning', ['foo' => 'baz']);
        self::assertCount(4, LogCollectorProcessor::getRecords());
    }

    public function testItCollectsRecordsAfterTheOtherProcessors(): void
    {
        self::getService(LoggerInterface::class)->info('some-message');

        $records = LogCollectorProcessor::getRecords();
        self::assertCount(1, $records);
        self::assertSame(['some-key' => 'some-value'], $records[0]->extra);
    }

    public function testSetUpMonologRemovesRecordsOfThePreviousTest(): void
    {
        self::getService(LoggerInterface::class)->info('some-message');
        self::assertCount(1, LogCollectorProcessor::getRecords());

        $this->setUpMonolog();

        self::assertSame([], LogCollectorProcessor::getRecords());
    }
}
