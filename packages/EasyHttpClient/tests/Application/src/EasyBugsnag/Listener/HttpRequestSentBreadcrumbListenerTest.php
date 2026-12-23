<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Application\EasyBugsnag\Listener;

use Bugsnag\Client;
use Bugsnag\Report;
use Carbon\Carbon;
use EonX\EasyHttpClient\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyHttpClient\Tests\Fixture\App\Client\SomeClient;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;

final class HttpRequestSentBreadcrumbListenerTest extends AbstractApplicationTestCase
{
    protected function setUp(): void
    {
        Carbon::setTestNow('2026-01-02 03:04:05.678901 UTC');
        self::bootKernel(['environment' => 'default_config']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function testRequestIsAddedToBugsnagReportAsBreadcrumb(): void
    {
        TestResponseFactory::addResponse(new SimpleTestResponse('https://eonx.com/', responseData: 'some-content'));
        $breadcrumbs = [];
        $client = self::getService(Client::class);
        $client->registerCallback(static function (Report $report) use (&$breadcrumbs): bool {
            $breadcrumbs = $report->toArray()['breadcrumbs'];

            return false;
        });

        $response = self::getService(SomeClient::class)->makeRequest();
        Carbon::setTestNow('2026-01-02 03:04:08.678901 UTC');
        $response->getContent();
        $client->notifyError('some-name', 'some-message');

        self::assertCount(1, $breadcrumbs);
        self::assertSame('HTTP Request Sent', $breadcrumbs[0]['name']);
        self::assertSame('request', $breadcrumbs[0]['type']);
        self::assertSame(
            [
                'Request' => 'GET - https://eonx.com',
                'Request Options' => '[]',
                'Response Status Code' => 200,
                'Response Content' => 'some-content',
                'Response Headers' => '[]',
                'Timing' => '02/01/2026 03:04:05.678901 - 02/01/2026 03:04:08.678901 | 3s after',
            ],
            $breadcrumbs[0]['metaData']
        );
    }
}
