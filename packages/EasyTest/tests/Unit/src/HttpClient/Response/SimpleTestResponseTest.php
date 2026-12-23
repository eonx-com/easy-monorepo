<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\HttpClient\Response;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;

final class SimpleTestResponseTest extends TestCase
{
    private const string URL = 'https://some-user:some-password@example.com:8080/some-path?foo=bar#some-fragment';

    protected function tearDown(): void
    {
        TestResponseFactory::reset();

        parent::tearDown();
    }

    /**
     * @see testItFailsWhenTheUrlDoesNotMatch
     */
    public static function provideNotMatchingUrls(): iterable
    {
        yield 'scheme' => [
            'url' => 'http://some-user:some-password@example.com:8080/some-path?foo=bar#some-fragment',
            'expectedMessage' => \sprintf('URL scheme for %s does not match', self::URL),
        ];

        yield 'host' => [
            'url' => 'https://some-user:some-password@example.org:8080/some-path?foo=bar#some-fragment',
            'expectedMessage' => \sprintf('URL host for %s does not match', self::URL),
        ];

        yield 'port' => [
            'url' => 'https://some-user:some-password@example.com:8081/some-path?foo=bar#some-fragment',
            'expectedMessage' => \sprintf('URL port for %s does not match', self::URL),
        ];

        yield 'user' => [
            'url' => 'https://another-user:some-password@example.com:8080/some-path?foo=bar#some-fragment',
            'expectedMessage' => \sprintf('URL user for %s does not match', self::URL),
        ];

        yield 'password' => [
            'url' => 'https://some-user:another-password@example.com:8080/some-path?foo=bar#some-fragment',
            'expectedMessage' => \sprintf('URL pass for %s does not match', self::URL),
        ];

        yield 'path' => [
            'url' => 'https://some-user:some-password@example.com:8080/another-path?foo=bar#some-fragment',
            'expectedMessage' => \sprintf('URL path for %s does not match', self::URL),
        ];

        yield 'fragment' => [
            'url' => 'https://some-user:some-password@example.com:8080/some-path?foo=bar#another-fragment',
            'expectedMessage' => \sprintf('URL fragment for %s does not match', self::URL),
        ];

        yield 'query' => [
            'url' => 'https://some-user:some-password@example.com:8080/some-path?foo=baz#some-fragment',
            'expectedMessage' => \sprintf('URL query for %s does not match', self::URL),
        ];

        yield 'invalid URL' => [
            'url' => 'https:///some-path',
            'expectedMessage' => 'Invalid URL for https:///some-path',
        ];
    }

    /**
     * @see testItReturnsTheResponse
     */
    public static function provideResponseData(): iterable
    {
        yield 'defaults' => [
            'arguments' => [],
            'expectedContent' => '[]',
            'expectedStatusCode' => 200,
        ];

        yield 'array' => [
            'arguments' => [
                'responseCode' => 201,
                'responseData' => ['foo' => 'bar'],
            ],
            'expectedContent' => '{"foo":"bar"}',
            'expectedStatusCode' => 201,
        ];

        yield 'string' => [
            'arguments' => [
                'responseCode' => 404,
                'responseData' => 'some-content',
            ],
            'expectedContent' => 'some-content',
            'expectedStatusCode' => 404,
        ];
    }

    public function testItFailsWhenTheArrangedUrlIsInvalid(): void
    {
        $sut = new SimpleTestResponse('https:///some-path');

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage('Invalid URL for https:///some-path');

        $sut('GET', 'https://example.com/some-path');
    }

    /**
     * @param non-empty-string $expectedMessage
     */
    #[DataProvider('provideNotMatchingUrls')]
    public function testItFailsWhenTheUrlDoesNotMatch(string $url, string $expectedMessage): void
    {
        $sut = new SimpleTestResponse(self::URL);

        try {
            $sut('GET', $url);
        } catch (ExpectationFailedException $exception) {
        }

        self::assertStringStartsWith($expectedMessage, isset($exception) ? $exception->getMessage() : '');
        self::assertSame($exception ?? null, TestResponseFactory::getException());
    }

    public function testItIgnoresTheMethodAndTheBody(): void
    {
        $sut = new SimpleTestResponse(self::URL);

        $response = $sut('DELETE', self::URL, ['body' => 'some-body']);

        self::assertSame(200, $response->getStatusCode());
    }

    #[DataProvider('provideResponseData')]
    public function testItReturnsTheResponse(array $arguments, string $expectedContent, int $expectedStatusCode): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        TestResponseFactory::addResponse(new SimpleTestResponse('https://example.com/some-path', ...$arguments));

        $response = $httpClient->request('GET', 'https://example.com/some-path');

        self::assertSame($expectedStatusCode, $response->getStatusCode());
        self::assertSame($expectedContent, $response->getContent(false));
    }

    public function testItReturnsTheResponseHeaders(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        TestResponseFactory::addResponse(new SimpleTestResponse(
            url: 'https://example.com/some-path',
            responseHeaders: [
                'x-some-header' => 'some-value',
            ]
        ));

        $response = $httpClient->request('GET', 'https://example.com/some-path');

        self::assertSame(
            [
                'x-some-header' => ['some-value'],
            ],
            $response->getHeaders()
        );
    }

    public function testItThrowsTheTransportException(): void
    {
        $httpClient = new MockHttpClient(new TestResponseFactory());
        TestResponseFactory::addResponse(new SimpleTestResponse(
            url: 'https://example.com/some-path',
            responseData: new TransportException('some-message')
        ));

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('some-message');

        $httpClient->request('GET', 'https://example.com/some-path')
            ->getStatusCode();
    }
}
