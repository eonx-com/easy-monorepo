<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Provider;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Stub\Reporter\ErrorReporterStub;
use PHPUnit\Framework\Attributes\DataProvider;

final class DefaultErrorReporterProviderTest extends AbstractApplicationTestCase
{
    /**
     * @see testGetReporters
     */
    public static function provideGetReportersData(): iterable
    {
        yield 'Exception ignored by all reporters' => [
            'uri' => '/failures/domain',
            'expectedLoggerReports' => 0,
            'expectedOtherReports' => 0,
        ];

        yield 'Exception ignored by logger' => [
            'uri' => '/failures/length',
            'expectedLoggerReports' => 0,
            'expectedOtherReports' => 1,
        ];

        yield 'Not ignored exception' => [
            'uri' => '/failures/unexpected',
            'expectedLoggerReports' => 1,
            'expectedOtherReports' => 1,
        ];
    }

    #[DataProvider('provideGetReportersData')]
    public function testGetReporters(string $uri, int $expectedLoggerReports, int $expectedOtherReports): void
    {
        self::bootKernel(['environment' => 'set_ignored_exceptions']);

        self::request($uri);

        self::assertCount($expectedLoggerReports, self::getLogger()->getErrorHandlerRecords());
        self::assertCount($expectedOtherReports, self::getService(ErrorReporterStub::class)->getReportedErrors());
    }
}
