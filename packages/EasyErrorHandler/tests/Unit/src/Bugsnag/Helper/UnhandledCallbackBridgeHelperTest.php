<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Bugsnag\Helper;

use Bugsnag\Configuration;
use Bugsnag\Report;
use EonX\EasyErrorHandler\Bugsnag\Helper\UnhandledCallbackBridgeHelper;
use Exception;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class UnhandledCallbackBridgeHelperTest extends TestCase
{
    #[TestWith([false, 0])]
    #[TestWith([null, 1])]
    #[TestWith([true, 1])]
    public function testInvoke(?bool $callbackResult, int $expectedNextCalls): void
    {
        $report = Report::fromPHPThrowable(new Configuration('some-key'), new Exception('Some message'));
        $nextReports = [];
        $sut = new UnhandledCallbackBridgeHelper(static fn(): ?bool => $callbackResult);

        $sut($report, static function (Report $report) use (&$nextReports): void {
            $nextReports[] = $report;
        });

        self::assertCount($expectedNextCalls, $nextReports);
    }
}
