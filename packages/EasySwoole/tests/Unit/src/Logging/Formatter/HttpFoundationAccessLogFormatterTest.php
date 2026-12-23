<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Logging\Formatter;

use Carbon\CarbonImmutable;
use EonX\EasySwoole\Common\Enum\RequestAttribute;
use EonX\EasySwoole\Logging\Formatter\HttpFoundationAccessLogFormatter;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class HttpFoundationAccessLogFormatterTest extends AbstractUnitTestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function testItSucceeds(): void
    {
        $formatter = new HttpFoundationAccessLogFormatter();
        $request = Request::create('/forgot-password-confirm?email=jane%40example.com&token=abc');

        $result = $formatter->formatAccessLog($request, new Response());

        self::assertSame('127.0.0.1 - "GET /forgot-password-confirm HTTP/1.1" 200 "Symfony"', $result);
    }

    public function testItSucceedsWithEasySwooleAttributes(): void
    {
        CarbonImmutable::setTestNow('2026-01-01 10:00:01.500 UTC');
        $formatter = new HttpFoundationAccessLogFormatter();
        $request = Request::create('/some-path');
        $request->attributes->set(
            RequestAttribute::EasySwooleRequestStartTime->value,
            CarbonImmutable::parse('2026-01-01 10:00:00', 'UTC')
        );
        $request->attributes->set(RequestAttribute::EasySwooleWorkerId->value, 2);

        $result = $formatter->formatAccessLog($request, new Response());

        self::assertSame(
            '127.0.0.1 - "GET /some-path HTTP/1.1" 200 "Symfony"'
            . ' - ReceivedAt: 2026-01-01T10:00:00+00:00 (1500ms) | SwooleWorker: 2',
            $result
        );
    }

    public function testItSucceedsWithQueryString(): void
    {
        $formatter = new HttpFoundationAccessLogFormatter(logQueryString: true);
        $request = Request::create('/forgot-password-confirm?email=jane%40example.com&token=abc');

        $result = $formatter->formatAccessLog($request, new Response());

        self::assertSame(
            '127.0.0.1 - "GET /forgot-password-confirm?email=jane%40example.com&token=abc HTTP/1.1" 200 "Symfony"',
            $result
        );
    }
}
