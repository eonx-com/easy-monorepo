<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Application\PsrLogger\Listener;

use Carbon\Carbon;
use EonX\EasyHttpClient\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyHttpClient\Tests\Fixture\App\Client\SomeClient;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

final class LogHttpRequestSentListenerTest extends AbstractApplicationTestCase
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

    public function testFailedRequestIsLoggedWithThrowable(): void
    {
        TestResponseFactory::addResponse(new SimpleTestResponse(
            url: 'https://eonx.com/',
            responseData: new TransportException('some-error')
        ));

        try {
            self::getService(SomeClient::class)->makeRequest();
            self::fail('The transport exception was not thrown.');
        } catch (TransportExceptionInterface) {
        }

        /** @var \EonX\EasyHttpClient\Tests\Stub\Logger\LoggerStub $logger */
        $logger = self::getService('logger');
        self::assertSame(
            [
                [
                    'context' => [
                        'http_options' => [],
                        'sent_at' => '02/01/2026 03:04:05.678901',
                    ],
                    'message' => 'Request: "GET https://eonx.com"',
                ],
                [
                    'context' => [
                        'class' => TransportException::class,
                        'message' => 'some-error',
                    ],
                    'message' => 'Throwable: "https://eonx.com"',
                ],
            ],
            $logger->getRecords()
        );
    }

    public function testSuccessfulRequestIsLoggedWithResponse(): void
    {
        TestResponseFactory::addResponse(new SimpleTestResponse(
            url: 'https://eonx.com/',
            responseData: 'some-content',
            responseHeaders: [
                'X-Some' => 'some-value',
            ],
            responseCode: 201
        ));

        $response = self::getService(SomeClient::class)->makeRequest([
            'headers' => [
                'X-Request' => 'some-request-value',
            ],
        ]);
        Carbon::setTestNow('2026-01-02 03:04:08.678901 UTC');
        $response->getContent();

        /** @var \EonX\EasyHttpClient\Tests\Stub\Logger\LoggerStub $logger */
        $logger = self::getService('logger');
        self::assertSame(
            [
                [
                    'context' => [
                        'http_options' => [
                            'headers' => [
                                'X-Request' => 'some-request-value',
                            ],
                        ],
                        'sent_at' => '02/01/2026 03:04:05.678901',
                    ],
                    'message' => 'Request: "GET https://eonx.com"',
                ],
                [
                    'context' => [
                        'content' => 'some-content',
                        'headers' => [
                            'x-some' => ['some-value'],
                        ],
                        'received_at' => '02/01/2026 03:04:08.678901',
                    ],
                    'message' => 'Response: "201 https://eonx.com"',
                ],
            ],
            $logger->getRecords()
        );
    }
}
