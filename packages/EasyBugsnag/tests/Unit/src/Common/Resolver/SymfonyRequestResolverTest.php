<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Resolver;

use Bugsnag\Client;
use EonX\EasyBugsnag\Common\Enum\ServerParam;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;

final class SymfonyRequestResolverTest extends AbstractUnitTestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER[ServerParam::ResolveRequestInCli->value]);

        parent::tearDown();
    }

    public function testReportHasConsoleCommandWithoutScriptName(): void
    {
        $argv = $_SERVER['argv'];
        $_SERVER['argv'] = ['bin/console', 'some:command', '--some-option'];

        try {
            self::getService(Client::class)->notifyError('Some error', 'Some message');
        } finally {
            $_SERVER['argv'] = $argv;
        }

        $report = $this->sendReport();
        self::assertSame('some:command', $report['metaData']['console']['Command']);
        self::assertSame(['--some-option'], $report['metaData']['console']['Options']);
    }

    public function testReportHasNoRequestDataOutsideOfRequest(): void
    {
        $_SERVER[ServerParam::ResolveRequestInCli->value] = true;

        self::getService(Client::class)->notifyError('Some error', 'Some message');

        $report = $this->sendReport();
        self::assertArrayNotHasKey('request', $report['metaData']);
        self::assertNull($report['context']);
    }

    public function testReportHasRequestData(): void
    {
        $_SERVER[ServerParam::ResolveRequestInCli->value] = true;

        $this->handleRequest('/notify');

        $report = $this->sendReport();
        self::assertSame('GET /notify', $report['context']);
        self::assertSame('127.0.0.1', $report['user']['id']);
        self::assertSame('http://localhost/notify', $report['metaData']['request']['url']);
    }
}
