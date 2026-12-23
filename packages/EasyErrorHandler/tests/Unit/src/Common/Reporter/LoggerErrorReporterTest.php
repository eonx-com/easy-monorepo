<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Reporter;

use EonX\EasyErrorHandler\Common\Reporter\LoggerErrorReporter;
use EonX\EasyErrorHandler\Common\Resolver\ErrorDetailsResolver;
use EonX\EasyErrorHandler\Common\Resolver\ErrorLogLevelResolver;
use EonX\EasyErrorHandler\Tests\Stub\Translator\TranslatorStub;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class LoggerErrorReporterTest extends TestCase
{
    public function testGetPriority(): void
    {
        $logger = new NullLogger();
        $sut = new LoggerErrorReporter(
            new ErrorDetailsResolver($logger, new TranslatorStub()),
            new ErrorLogLevelResolver(),
            $logger,
            priority: 5
        );

        $result = $sut->getPriority();

        self::assertSame(5, $result);
    }
}
