<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Reporter;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use EonX\EasyErrorHandler\Tests\Stub\Exception\ValidationExceptionStub;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class LoggerErrorReporterTest extends AbstractApplicationTestCase
{
    /**
     * @see testReport
     */
    public static function provideReportData(): iterable
    {
        yield 'Unexpected exception' => [
            'environment' => 'test',
            'uri' => '/failures/unexpected',
            'expectedLevel' => 'error',
            'expectedMessage' => 'Some internal message',
            'expectedDetails' => [
                'class' => RuntimeException::class,
                'code' => 56,
                'message' => 'Some internal message',
            ],
        ];

        $translatableDetails = [
            'class' => BaseExceptionStub::class,
            'code' => 12,
            'message' => 'some.exception_message',
            'sub_code' => 34,
            'status_code' => 402,
            'message_params' => ['%param%' => 'some-param'],
            'user_message' => 'some.user_message',
            'user_message_params' => ['%param%' => 'some-user-param'],
        ];

        yield 'Message is not translated by default' => [
            'environment' => 'test',
            'uri' => '/failures/translatable',
            'expectedLevel' => 'info',
            'expectedMessage' => 'some.exception_message',
            'expectedDetails' => $translatableDetails,
        ];

        yield 'Message is translated to configured locale' => [
            'environment' => 'translate_internal_messages',
            'uri' => '/failures/translatable',
            'expectedLevel' => 'info',
            'expectedMessage' => 'Un message interne avec some-param',
            'expectedDetails' => $translatableDetails,
        ];

        yield 'Exception skips translation' => [
            'environment' => 'translate_internal_messages',
            'uri' => '/failures/skip-translation',
            'expectedLevel' => 'info',
            'expectedMessage' => 'some.exception_message',
            'expectedDetails' => [
                'class' => BaseExceptionStub::class,
                'code' => 0,
                'message' => 'some.exception_message',
                'sub_code' => 0,
                'status_code' => 500,
                'message_params' => [],
                'user_message' => 'some.user_message',
                'user_message_params' => [],
            ],
        ];

        yield 'Exception with violations' => [
            'environment' => 'test',
            'uri' => '/failures/validation',
            'expectedLevel' => 'info',
            'expectedMessage' => 'Some validation',
            'expectedDetails' => [
                'class' => ValidationExceptionStub::class,
                'code' => 0,
                'message' => 'Some validation',
                'sub_code' => 0,
                'status_code' => 400,
                'message_params' => [],
                'user_message' => 'exceptions.not_valid',
                'user_message_params' => [],
                'violations' => [
                    'some-field' => ['Some violation'],
                    'another-field' => ['Another violation'],
                ],
            ],
        ];
    }

    #[DataProvider('provideReportData')]
    public function testReport(
        string $environment,
        string $uri,
        string $expectedLevel,
        string $expectedMessage,
        array $expectedDetails,
    ): void {
        self::bootKernel(['environment' => $environment]);

        self::request($uri);

        $records = self::getLogger()->getErrorHandlerRecords();
        self::assertCount(1, $records);
        $details = $records[0]['context']['exception'];
        self::assertStringEndsWith('/FailureController.php', $details['file']);
        self::assertSame('__invoke', $details['trace'][0]['function']);
        unset($details['file'], $details['line'], $details['trace']);
        self::assertSame($expectedLevel, $records[0]['level']);
        self::assertSame($expectedMessage, $records[0]['message']);
        self::assertSame($expectedDetails, $details);
    }

    public function testReportUsesErrorLogLevelForErrorException(): void
    {
        self::bootKernel();

        self::request('/failures/error');

        self::assertSame(['error'], \array_column(self::getLogger()->getErrorHandlerRecords(), 'level'));
    }
}
