<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Trait\HttpClientApplicationTestTrait;
use EonX\EasyTest\Tests\Unit\AbstractApplicationTestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class HttpClientApplicationTestTraitTest extends AbstractApplicationTestCase
{
    use HttpClientApplicationTestTrait;

    public function testArrangeHttpResponseAddsOneResponseByDefault(): void
    {
        self::arrangeHttpResponse('https://example.com/some-path');

        $response = self::getService(HttpClientInterface::class)->request('GET', 'https://example.com/some-path');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('[]', $response->getContent());
        self::assertTrue(TestResponseFactory::areAllResponsesUsed());
    }

    public function testArrangeHttpResponsePassesAllArguments(): void
    {
        $httpClient = self::getService(HttpClientInterface::class);
        self::arrangeHttpResponse(
            url: 'https://example.com/some-path',
            query: ['page' => 1],
            responseData: ['some-key' => 'some-value'],
            responseHeaders: ['x-response-header' => 'some-response-value'],
            responseCode: 201,
            requestsCount: 2,
        );

        $firstResponse = $httpClient->request('GET', 'https://example.com/some-path', ['query' => ['page' => 1]]);
        $secondResponse = $httpClient->request('POST', 'https://example.com/some-path', ['query' => ['page' => 1]]);

        self::assertSame(201, $firstResponse->getStatusCode());
        self::assertSame(['x-response-header' => ['some-response-value']], $firstResponse->getHeaders());
        self::assertSame(['some-key' => 'some-value'], $firstResponse->toArray());
        self::assertSame(['some-key' => 'some-value'], $secondResponse->toArray());
    }

    public function testArrangeHttpResponseWithTransportExceptionAddsOneResponseByDefault(): void
    {
        self::arrangeHttpResponseWithTransportException('https://example.com/some-path');

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('Test exception arranged by ');

        self::getService(HttpClientInterface::class)->request('GET', 'https://example.com/some-path')
            ->getStatusCode();
    }

    public function testArrangeHttpResponseWithTransportExceptionPassesAllArguments(): void
    {
        $httpClient = self::getService(HttpClientInterface::class);
        self::arrangeHttpResponseWithTransportException(
            url: 'https://example.com/some-path',
            query: ['page' => 1],
            requestsCount: 2,
        );
        $exceptionCount = 0;

        for ($i = 0; $i < 2; $i++) {
            try {
                $httpClient->request('GET', 'https://example.com/some-path', ['query' => ['page' => 1]])
                    ->getStatusCode();
            } catch (TransportException) {
                $exceptionCount++;
            }
        }

        self::assertSame(2, $exceptionCount);
    }
}
