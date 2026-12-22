<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Laravel;

use Bugsnag\Client;
use EonX\EasyBugsnag\Common\Enum\ServerParam;

final class LaravelRequestResolverTest extends AbstractLaravelTestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER[ServerParam::ResolveRequestInCli->value]);

        parent::tearDown();
    }

    public function testReportHasRequestData(): void
    {
        $_SERVER[ServerParam::ResolveRequestInCli->value] = true;

        $this->handleRequest('/notify');

        $this->getApp()
            ->make(Client::class)
            ->flush();
        $report = $this->getRequestRecorder()
            ->getReports()[0];
        self::assertSame('GET /notify', $report['context']);
        self::assertSame('http://localhost/notify', $report['metaData']['request']['url']);
    }
}
