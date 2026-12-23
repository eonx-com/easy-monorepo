<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\HttpClient\Response;

use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\StrictTestResponse;
use EonX\EasyTest\Tests\Fixture\Enum\DummyEnum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use UnexpectedValueException;

final class StrictTestResponseTest extends TestCase
{
    protected function tearDown(): void
    {
        TestResponseFactory::reset();

        parent::tearDown();
    }

    /**
     * @see testItFailsWhenRequestDataIsExpectedButRequestHasNoBody
     */
    public static function provideExpectedRequestDataWithoutRequestBody(): iterable
    {
        yield 'No body with json arranged' => [
            'arrangedBody' => null,
            'arrangedJson' => [
                'foo' => 'bar',
            ],
            'options' => [
                'normalized_headers' => [],
            ],
        ];

        yield 'No body with body arranged' => [
            'arrangedBody' => [
                'foo' => 'bar',
            ],
            'arrangedJson' => null,
            'options' => [
                'normalized_headers' => [],
            ],
        ];

        yield 'Empty body with json arranged' => [
            'arrangedBody' => null,
            'arrangedJson' => [
                'foo' => 'bar',
            ],
            'options' => [
                'normalized_headers' => [],
                'body' => '',
            ],
        ];

        yield 'Empty body with body arranged' => [
            'arrangedBody' => [
                'foo' => 'bar',
            ],
            'arrangedJson' => null,
            'options' => [
                'normalized_headers' => [],
                'body' => '',
            ],
        ];
    }

    /**
     * @see testItFailsWhenTheRequestDoesNotMatch
     */
    public static function provideNotMatchingRequests(): iterable
    {
        yield 'Another method' => [
            'arrangement' => [
                'method' => 'POST',
            ],
            'options' => [],
            'expectedMessage' => 'Request method for https://example.com does not match',
        ];

        yield 'Another query' => [
            'arrangement' => [
                'method' => 'PUT',
                'query' => [
                    'foo' => 'bar',
                ],
            ],
            'options' => [],
            'expectedMessage' => 'URL query for https://example.com does not match',
        ];

        yield 'Another header' => [
            'arrangement' => [
                'method' => 'PUT',
                'headers' => [
                    'X-Some-Header' => 'some-value',
                ],
            ],
            'options' => [
                'normalized_headers' => [
                    'x-some-header' => ['X-Some-Header: another-value'],
                ],
            ],
            'expectedMessage' => 'Request headers for https://example.com do not match',
        ];

        yield 'Missing header' => [
            'arrangement' => [
                'method' => 'PUT',
                'headers' => [
                    'X-Some-Header' => 'some-value',
                ],
            ],
            'options' => [],
            'expectedMessage' => 'Request headers for https://example.com do not match',
        ];

        yield 'Another body' => [
            'arrangement' => [
                'method' => 'PUT',
                'body' => [
                    'foo' => 'bar',
                ],
            ],
            'options' => [
                'body' => 'foo=baz',
            ],
            'expectedMessage' => 'Request body parameters for https://example.com do not match',
        ];

        yield 'Another json' => [
            'arrangement' => [
                'method' => 'PUT',
                'json' => [
                    'foo' => 'bar',
                ],
            ],
            'options' => [
                'body' => '{"foo":"baz"}',
            ],
            'expectedMessage' => 'Request body parameters for https://example.com do not match',
        ];

        yield 'Another json parameter name' => [
            'arrangement' => [
                'method' => 'PUT',
                'json' => ['foo' => 'bar'],
            ],
            'options' => [
                'body' => '{"another":"bar"}',
            ],
            'expectedMessage' => 'Request body parameters for https://example.com do not match',
        ];

        yield 'Another nested json value' => [
            'arrangement' => [
                'method' => 'PUT',
                'json' => ['foo' => ['bar' => 'baz']],
            ],
            'options' => [
                'body' => '{"foo":{"bar":"another"}}',
            ],
            'expectedMessage' => 'Request body parameters for https://example.com do not match',
        ];

        yield 'Another json type' => [
            'arrangement' => [
                'method' => 'PUT',
                'json' => ['id' => 1],
            ],
            'options' => [
                'body' => '{"id":"1"}',
            ],
            'expectedMessage' => 'Request body parameters for https://example.com do not match',
        ];

        yield 'Body that is not arranged' => [
            'arrangement' => [
                'method' => 'PUT',
            ],
            'options' => [
                'body' => 'foo=bar',
            ],
            'expectedMessage' => 'You should provide request data for https://example.com',
        ];
    }

    /**
     * @see testItSucceedsWithUnsortedQuery
     */
    public static function provideQueryData(): iterable
    {
        yield 'Data only in query' => [
            'arrangedQuery' => [
                'bar' => 'baz',
                'foo' => 'bar',
            ],
            'arrangedUrl' => 'https://example.com',
            'url' => 'https://example.com?foo=bar&bar=baz',
        ];

        yield 'Data in query and in url' => [
            'arrangedQuery' => [
                'bar' => 'baz',
                'foo' => 'bar',
            ],
            'arrangedUrl' => 'https://example.com?gaz=qux&haz=quux',
            'url' => 'https://example.com?gaz=qux&foo=bar&haz=quux&bar=baz',
        ];

        yield 'Data only in url' => [
            'arrangedQuery' => [],
            'arrangedUrl' => 'https://example.com?bar=baz&foo=bar',
            'url' => 'https://example.com?foo=bar&bar=baz',
        ];

        yield 'Array in query' => [
            'arrangedQuery' => [
                'tags' => [
                    'bar',
                    'foo',
                ],
            ],
            'arrangedUrl' => 'https://example.com',
            'url' => 'https://example.com?tags[0]=foo&tags[1]=bar',
        ];
    }

    /**
     * @see testItSucceedsWithoutRequestData
     */
    public static function provideRequestOptionsWithoutBody(): iterable
    {
        yield 'No body with nothing arranged' => [
            'arrangedBody' => null,
            'arrangedJson' => null,
            'options' => [
                'normalized_headers' => [],
            ],
        ];

        yield 'Empty body with nothing arranged' => [
            'arrangedBody' => null,
            'arrangedJson' => null,
            'options' => [
                'normalized_headers' => [],
                'body' => '',
            ],
        ];

        yield 'No body with empty body arranged' => [
            'arrangedBody' => [],
            'arrangedJson' => null,
            'options' => [
                'normalized_headers' => [],
            ],
        ];

        yield 'Empty body with empty body arranged' => [
            'arrangedBody' => [],
            'arrangedJson' => null,
            'options' => [
                'normalized_headers' => [],
                'body' => '',
            ],
        ];

        yield 'No body with empty json arranged' => [
            'arrangedBody' => null,
            'arrangedJson' => [],
            'options' => [
                'normalized_headers' => [],
            ],
        ];

        yield 'Empty body with empty json arranged' => [
            'arrangedBody' => null,
            'arrangedJson' => [],
            'options' => [
                'normalized_headers' => [],
                'body' => '',
            ],
        ];
    }

    public function testItFailsWhenJsonIsArrangedForAFormBody(): void
    {
        $sut = new StrictTestResponse(
            method: 'POST',
            url: 'https://example.com',
            json: [
                'foo' => 'bar',
            ],
        );

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'Invalid JSON in request body, probably you should pass `body` instead of `json` for https://example.com'
        );

        $sut(
            method: 'POST',
            url: 'https://example.com',
            options: [
                'normalized_headers' => [],
                'body' => 'foo=bar',
            ]
        );
    }

    #[DataProvider('provideExpectedRequestDataWithoutRequestBody')]
    public function testItFailsWhenRequestDataIsExpectedButRequestHasNoBody(
        ?array $arrangedBody,
        ?array $arrangedJson,
        array $options,
    ): void {
        $sut = new StrictTestResponse(
            method: 'POST',
            url: 'https://example.com',
            body: $arrangedBody,
            json: $arrangedJson,
        );
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage('Request to https://example.com has no body, but request data is expected');

        try {
            $sut(
                method: 'POST',
                url: 'https://example.com',
                options: $options
            );
        } finally {
            self::assertInstanceOf(ExpectationFailedException::class, TestResponseFactory::getException());
        }
    }

    /**
     * @param non-empty-string $expectedMessage
     */
    #[DataProvider('provideNotMatchingRequests')]
    public function testItFailsWhenTheRequestDoesNotMatch(
        array $arrangement,
        array $options,
        string $expectedMessage,
    ): void {
        $sut = new StrictTestResponse(...$arrangement, url: 'https://example.com');

        try {
            $sut(
                method: 'PUT',
                url: 'https://example.com',
                options: [
                    'normalized_headers' => [],
                    ...$options,
                ]
            );
        } catch (ExpectationFailedException $exception) {
        }

        self::assertStringStartsWith($expectedMessage, isset($exception) ? $exception->getMessage() : '');
        self::assertSame($exception ?? null, TestResponseFactory::getException());
    }

    public function testItSucceedsWithFormBodyAndHeaders(): void
    {
        $sut = new StrictTestResponse(
            method: 'POST',
            url: 'https://example.com',
            body: [
                'foo' => 'bar',
                'tags' => ['some-tag', 'another-tag'],
            ],
            headers: [
                'X-Some-Header' => 'some-value',
            ],
        );

        $mockResponse = $sut(
            method: 'POST',
            url: 'https://example.com',
            options: [
                'normalized_headers' => [
                    'x-some-header' => ['X-Some-Header: some-value'],
                    'accept' => ['Accept: */*'],
                ],
                'body' => 'tags[0]=another-tag&tags[1]=some-tag&foo=bar',
            ]
        );

        self::assertSame(200, $mockResponse->getStatusCode());
    }

    public function testItSucceedsWithNotStringData(): void
    {
        $uuid = Uuid::v6();
        $enum = DummyEnum::SomeCase;
        $sut = new StrictTestResponse(
            method: 'POST',
            url: 'https://example.com',
            json: [
                'enum' => $enum,
                'uuid' => $uuid,
                'some-data' => [
                    'some-data' => 'some-value',
                ],
            ],
        );

        $mockResponse = $sut(
            method: 'POST',
            url: 'https://example.com',
            options: [
                'normalized_headers' => [],
                'body' => \json_encode([
                    'enum' => $enum,
                    'uuid' => $uuid,
                    'some-data' => [
                        'some-data' => 'some-value',
                    ],
                ]),
            ]
        );

        self::assertSame(200, $mockResponse->getStatusCode());
    }

    #[DataProvider('provideQueryData')]
    public function testItSucceedsWithUnsortedQuery(array $arrangedQuery, string $arrangedUrl, string $url): void
    {
        $sut = new StrictTestResponse(
            method: 'GET',
            url: $arrangedUrl,
            query: $arrangedQuery,
        );

        $mockResponse = $sut(
            method: 'GET',
            url: $url,
            options: [
                'normalized_headers' => [],
            ]
        );

        self::assertSame(200, $mockResponse->getStatusCode());
    }

    public function testItSucceedsWithUnsortedRequestData(): void
    {
        $sut = new StrictTestResponse(
            method: 'POST',
            url: 'https://example.com',
            json: [
                'foo' => 'bar',
                'bar' => 'baz',
                'tags' => ['foo', 'bar'],
            ],
        );

        $mockResponse = $sut(
            method: 'POST',
            url: 'https://example.com',
            options: [
                'normalized_headers' => [],
                'body' => \json_encode([
                    'bar' => 'baz',
                    'foo' => 'bar',
                    'tags' => ['foo', 'bar'],
                ]),
            ]
        );

        self::assertSame(200, $mockResponse->getStatusCode());
    }

    #[DataProvider('provideRequestOptionsWithoutBody')]
    public function testItSucceedsWithoutRequestData(?array $arrangedBody, ?array $arrangedJson, array $options): void
    {
        $sut = new StrictTestResponse(
            method: 'POST',
            url: 'https://example.com',
            body: $arrangedBody,
            json: $arrangedJson,
        );

        $mockResponse = $sut(
            method: 'POST',
            url: 'https://example.com',
            options: $options
        );

        self::assertSame(200, $mockResponse->getStatusCode());
    }
}
