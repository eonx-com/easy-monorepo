<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Trait\HttpClientUnitTestTrait;
use EonX\EasyTest\Tests\Fixture\PhpUnit\AbstractHttpClientTraitTestCase;
use EonX\EasyTest\Tests\Fixture\Runner\TestCaseRunner;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Throwable;

final class HttpClientUnitTestTraitTest extends TestCase
{
    use HttpClientUnitTestTrait;

    public function testArrangeHttpResponseAddsOneResponseByDefault(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        self::arrangeHttpResponse('GET', 'https://example.com/some-path');

        $response = $httpClient->request('GET', 'https://example.com/some-path');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('[]', $response->getContent());
        self::assertTrue(TestResponseFactory::areAllResponsesUsed());
    }

    public function testArrangeHttpResponsePassesAllArguments(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        self::arrangeHttpResponse(
            method: 'POST',
            url: 'https://example.com/some-path',
            query: ['page' => 1],
            body: ['foo' => 'bar'],
            headers: ['X-Some-Header' => 'some-value'],
            responseData: ['some-key' => 'some-value'],
            responseHeaders: ['x-response-header' => 'some-response-value'],
            responseCode: 201,
            requestsCount: 2,
        );
        self::arrangeHttpResponse(
            method: 'PUT',
            url: 'https://example.com/some-path',
            json: ['foo' => 'baz'],
        );
        $postOptions = [
            'body' => ['foo' => 'bar'],
            'headers' => ['X-Some-Header' => 'some-value'],
            'query' => ['page' => 1],
        ];

        $firstResponse = $httpClient->request('POST', 'https://example.com/some-path', $postOptions);
        $secondResponse = $httpClient->request('POST', 'https://example.com/some-path', $postOptions);
        $thirdResponse = $httpClient->request('PUT', 'https://example.com/some-path', ['json' => ['foo' => 'baz']]);

        self::assertSame(201, $firstResponse->getStatusCode());
        self::assertSame(['x-response-header' => ['some-response-value']], $firstResponse->getHeaders());
        self::assertSame(['some-key' => 'some-value'], $firstResponse->toArray());
        self::assertSame(['some-key' => 'some-value'], $secondResponse->toArray());
        self::assertSame(200, $thirdResponse->getStatusCode());
    }

    public function testArrangeHttpResponseWithTransportExceptionPassesAllArguments(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        self::arrangeHttpResponseWithTransportException(
            method: 'POST',
            url: 'https://example.com/some-path',
            query: ['page' => 1],
            body: ['foo' => 'bar'],
            headers: ['X-Some-Header' => 'some-value'],
        );
        self::arrangeHttpResponseWithTransportException(
            method: 'PUT',
            url: 'https://example.com/some-path',
            json: ['foo' => 'baz'],
            requestsCount: 2,
        );
        $messages = [];

        foreach (
            [
                [
                    'POST',
                    [
                        'body' => ['foo' => 'bar'],
                        'headers' => ['X-Some-Header' => 'some-value'],
                        'query' => ['page' => 1],
                    ],
                ],
                ['PUT', ['json' => ['foo' => 'baz']]],
                ['PUT', ['json' => ['foo' => 'baz']]],
            ] as [$method, $options]
        ) {
            try {
                $httpClient->request($method, 'https://example.com/some-path', $options)
                    ->getStatusCode();
            } catch (TransportException $exception) {
                $messages[] = $exception->getMessage();
            }
        }

        self::assertCount(3, $messages);
        self::assertStringStartsWith('Test exception arranged by ', $messages[0]);
    }

    #[TestWith(['arrangeHttpResponse'])]
    #[TestWith(['arrangeHttpResponseWithTransportException'])]
    public function testArrangeMethodsPassTheHeaders(string $method): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        self::{$method}(
            method: 'GET',
            url: 'https://example.com/some-path',
            headers: ['X-Some-Header' => 'some-value'],
        );

        try {
            $httpClient->request('GET', 'https://example.com/some-path');
        } catch (Throwable $exception) {
        }

        TestResponseFactory::reset();
        self::assertStringStartsWith(
            'Request headers for https://example.com/some-path do not match',
            isset($exception) ? $exception->getMessage() : ''
        );
    }

    public function testPhpUnitCallsTheHooksOfTheTrait(): void
    {
        $output = TestCaseRunner::run(AbstractHttpClientTraitTestCase::class);

        self::assertStringContainsString('SomeTest::testFirstDoesNotUseTheResponse', $output);
        self::assertStringContainsString('Not all responses were used.', $output);
        self::assertStringContainsString('Failures: 1', $output);
    }

    public function testSetUpHttpClientRemovesResponsesOfThePreviousTest(): void
    {
        self::arrangeHttpResponse('GET', 'https://example.com/some-path');

        $this->setUpHttpClient();

        self::assertTrue(TestResponseFactory::areAllResponsesUsed());
    }

    public function testTearDownHttpClientFailsWhenAResponseIsNotUsed(): void
    {
        self::arrangeHttpResponse('GET', 'https://example.com/some-path');

        try {
            $this->tearDownHttpClient();
        } catch (ExpectationFailedException $exception) {
        }

        TestResponseFactory::reset();
        self::assertStringStartsWith(
            'Not all responses were used.',
            isset($exception) ? $exception->getMessage() : ''
        );
    }

    public function testTearDownHttpClientRethrowsAnExceptionThatTheApplicationCaught(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());

        try {
            $httpClient->request('GET', 'https://example.com/some-path');
        } catch (RuntimeException $caughtException) {
        }

        try {
            $this->tearDownHttpClient();
        } catch (RuntimeException $rethrownException) {
        }

        TestResponseFactory::reset();
        self::assertNotNull($caughtException ?? null);
        self::assertSame($caughtException, $rethrownException ?? null);
    }
}
