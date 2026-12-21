<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\EasyErrorHandler\Provider;

use Composer\InstalledVersions;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\Exception\DummyBException;
use EonX\EasyErrorHandler\Common\Strategy\VerboseStrategyInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;

final class ApiPlatformErrorResponseBuilderProviderTest extends AbstractApplicationTestCase
{
    /**
     * @see testBuildErrorResponse
     * @see testBuildExtendedErrorResponse
     */
    public static function provideDataForBuildErrorResponse(): iterable
    {
        // Symfony 8.1 changed the backed enum denormalization message in BackedEnumNormalizer
        $hasNewEnumMessage = \version_compare(
            (string) InstalledVersions::getVersion('symfony/serializer'),
            '8.1.0',
            '>='
        );
        $enumViolationMessage = $hasNewEnumMessage
            ? 'The data must be one of the following values: "active", "inactive"'
            : 'The value should be a valid choice.';
        $enumExceptionMessage = $hasNewEnumMessage
            ? 'status: The data must be one of the following values: "active", "inactive"'
            : 'status: This value should be of type int|string.';
        // API Platform 5.1 embeds relations to resources without an item operation (blank nodes)
        $hasBlankNodeRelations = \version_compare(
            (string) InstalledVersions::getVersion('api-platform/metadata'),
            '5.1.0',
            '>='
        );
        $blankNodeViolationMessage = $hasBlankNodeRelations
            ? 'This value should be of type array|string.'
            : 'This value should be an IRI.';

        yield 'ValidationException' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'status' => 'active',
                'weight' => 11,
            ],
            'violations' => [
                'title' => [
                    'This value should not be blank.',
                    'This value should not be null.',
                ],
            ],
            'exceptionMessage' => "title: This value should not be blank.\ntitle: This value should not be null.",
        ];

        yield 'ValidationException when enum' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'status' => 'some-non-existing-status',
                'weight' => 11,
            ],
            'violations' => [
                'status' => [
                    $enumViolationMessage,
                ],
            ],
            'exceptionMessage' => $enumExceptionMessage,
        ];

        yield 'Carbon date with custom Normalizer is empty string' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'someCarbonImmutableDate' => '',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'someCarbonImmutableDate' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'someCarbonImmutableDate: This value should be of type CarbonImmutable.',
        ];

        yield 'Carbon date with custom Normalizer is NULL' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'someCarbonImmutableDate' => null,
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'someCarbonImmutableDate' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'someCarbonImmutableDate: This value should be of type CarbonImmutable.',
        ];

        yield 'invalid Carbon date format with custom Normalizer' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'someCarbonImmutableDate' => 'some invalid date',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'someCarbonImmutableDate' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'someCarbonImmutableDate: This value should be of type CarbonImmutable.',
        ];

        yield 'custom Normalizer throwing without a deserialization path' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'isbn' => 'not-an-isbn',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                '' => [
                    'The input data is misformatted.',
                ],
            ],
            'exceptionMessage' => 'Custom message from custom IsbnNormalizer.',
        ];

        yield 'custom Normalizer receiving a non-string value' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'isbn' => ['some' => 'object'],
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                '' => [
                    'The input data is misformatted.',
                ],
            ],
            'exceptionMessage' => 'Custom message from custom IsbnNormalizer.',
        ];

        yield 'invalid argument type' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'pageCount' => 'some string',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'pageCount' => [
                    'This value should be of type int.',
                ],
            ],
            'exceptionMessage' => 'pageCount: This value should be of type int.',
        ];

        yield 'NULL value' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'pageCount' => null,
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'pageCount' => [
                    'This value should be of type int.',
                ],
            ],
            'exceptionMessage' => 'pageCount: This value should be of type int.',
        ];

        yield 'missing constructor argument' => [
            'url' => '/books',
            'json' => [],
            'violations' => [
                'description' => [
                    'This value should be of type string.',
                ],
                'printingHouse' => [
                    'This value should be of type PrintingHouse.',
                ],
                'weight' => [
                    'This value should be of type int.',
                ],
            ],
            'exceptionMessage' => "description: This value should be of type string.\nweight: This value should"
                . " be of type int.\nprintingHouse: This value should be of type PrintingHouse.",
        ];

        yield 'invalid constructor Enum argument' => [
            'url' => '/printing-houses',
            'json' => [
                'name' => 'some name',
                'status' => 'some-non-existing-status',
            ],
            'violations' => [
                'status' => [
                    $enumViolationMessage,
                ],
            ],
            'exceptionMessage' => $enumExceptionMessage,
        ];

        yield 'missing constructor argument in DTO' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'author' => [],
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'author.age' => [
                    'This value should be of type int.',
                ],
                'author.name' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => "author.name: This value should be of type string.\nauthor.age:"
                . ' This value should be of type int.',
        ];

        yield 'invalid constructor argument type' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'weight' => 'some string',
            ],
            'violations' => [
                'weight' => [
                    'This value should be of type int.',
                ],
            ],
            'exceptionMessage' => 'weight: This value should be of type int.',
        ];

        yield 'input data is misformatted when invalid argument in DTO' => [
            'url' => '/book-categories-dto',
            'json' => [
                'name' => 'some name',
                'rank' => 'some string',
            ],
            'violations' => [
                'rank' => [
                    'This value should be of type int.',
                ],
            ],
            'exceptionMessage' => 'rank: This value should be of type int.',
        ];

        yield 'missing constructor argument in DTO when input DTO' => [
            'url' => '/book-categories-dto-with-constructor',
            'json' => [
                'name' => 'some name',
            ],
            'violations' => [
                'rank' => [
                    'This value should be of type int.',
                ],
            ],
            'exceptionMessage' => 'rank: This value should be of type int.',
        ];

        yield 'invalid IRI format' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'category' => 'some invalid IRI',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'category' => [
                    'Invalid IRI "some invalid IRI".',
                ],
            ],
            'exceptionMessage' => 'category: This value should be of type Category.',
        ];

        yield 'invalid IRI type when constructor parameter' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'printingHouse' => 'some string',
            ],
            'violations' => [
                'printingHouse' => [
                    'Invalid IRI "some string".',
                ],
            ],
            'exceptionMessage' => 'printingHouse: This value should be of type PrintingHouse.',
        ];

        yield 'invalid IRI type when input dto' => [
            'url' => '/invoices',
            'json' => [
                'payment' => 'some invalid iri',
            ],
            'violations' => [
                'payment' => [
                    'Invalid IRI "some invalid iri".',
                ],
            ],
            'exceptionMessage' => 'payment: This value should be of type Payment.',
        ];

        yield 'item not found by IRI type when input dto' => [
            'url' => '/invoices',
            'json' => [
                'payment' => '/payments/435411d5-72cb-4169-ae44-4e0deb742d9a',
            ],
            'violations' => [
                'payment' => [
                    'Item not found for "/payments/435411d5-72cb-4169-ae44-4e0deb742d9a".',
                ],
            ],
            'exceptionMessage' => 'payment: This value should be of type Payment.',
        ];

        yield 'invalid IRI when input dto' => [
            'url' => '/invoices',
            'json' => [
                'payment' => '/payments/123',
            ],
            'violations' => [
                'payment' => [
                    'Invalid IRI "/payments/123".',
                ],
            ],
            'exceptionMessage' => 'payment: This value should be of type Payment.',
        ];

        yield 'different object IRI when constructor parameter' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'printingHouse' => '/publishing-houses/1',
            ],
            'violations' => [
                'printingHouse' => [
                    'Invalid IRI "/publishing-houses/1".',
                ],
            ],
            'exceptionMessage' => 'printingHouse: This value should be of type PrintingHouse.',
        ];

        yield 'date is empty string' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'publishedAt' => '',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'publishedAt' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'date is NULL' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'publishedAt' => null,
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'publishedAt' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'invalid date' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'weight' => 11,
                'publishedAt' => 'some invalid date',
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'publishedAt' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'invalid date format' => [
            'url' => '/books',
            'json' => [
                'availableFrom' => '2024-04-22T01:01:00+11:00',
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'weight' => 11,
            ],
            'violations' => [
                'availableFrom' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'availableFrom: This value should be of type string|null.',
        ];

        yield 'date is empty string, when constructor parameter' => [
            'url' => '/notes',
            'json' => [
                'text' => 'some text',
                'publishedAt' => '',
            ],
            'violations' => [
                'publishedAt' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'date is NULL, when constructor parameter' => [
            'url' => '/notes',
            'json' => [
                'text' => 'some text',
                'publishedAt' => null,
            ],
            'violations' => [
                'publishedAt' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'invalid date, when constructor parameter' => [
            'url' => '/notes',
            'json' => [
                'text' => 'some text',
                'publishedAt' => 'some invalid date',
            ],
            'violations' => [
                'publishedAt' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'invalid date format, when constructor parameter' => [
            'url' => '/notes',
            'json' => [
                'text' => 'some text',
                'publishedAt' => '2024-04-22T01:01:00+11:00',
            ],
            'violations' => [
                'publishedAt' => [
                    'This value is not a valid date/time.',
                ],
            ],
            'exceptionMessage' => 'publishedAt: This value should be of type string.',
        ];

        yield 'invalid constructor argument in DTO' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'printingHouse' => '/printing-houses/1',
                'author' => [
                    'age' => 'some string',
                ],
            ],
            'violations' => [
                'author.age' => [
                    'This value should be of type int.',
                ],
                'author.name' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => "author.name: This value should be of type string.\nauthor.age:"
                . ' This value should be of type int.',
        ];

        yield 'invalid IRI type' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'printingHouse' => '/printing-houses/1',
                'publishingHouse' => 123,
            ],
            'violations' => [
                'publishingHouse' => [
                    'This value should be an IRI.',
                ],
            ],
            'exceptionMessage' => 'publishingHouse: This value should be of type array|string.',
        ];

        yield 'invalid IRI type when blank node' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'category' => 123,
                'printingHouse' => '/printing-houses/1',
            ],
            'violations' => [
                'category' => [
                    $blankNodeViolationMessage,
                ],
            ],
            'exceptionMessage' => 'category: This value should be of type array|string.',
        ];

        yield 'null IRI when constructor parameter' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'printingHouse' => null,
            ],
            'violations' => [
                'printingHouse' => [
                    'This value should be an IRI.',
                ],
            ],
            'exceptionMessage' => 'printingHouse: This value should be of type array|string.',
        ];

        yield 'nested document' => [
            'url' => '/books',
            'json' => [
                'title' => 'some title',
                'description' => 'some description',
                'weight' => 11,
                'printingHouse' => '/printing-houses/1',
                'publishingHouse' => [
                    'name' => 'some name',
                ],
            ],
            'violations' => [
                'publishingHouse' => [
                    'This value should be an IRI.',
                ],
            ],
            'exceptionMessage' => 'publishingHouse: This value should be of type array|string.',
        ];

        yield 'missing constructor argument with serializedName attribute' => [
            'url' => '/payments',
            'json' => [],
            'violations' => [
                'type' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'paymentType: This value should be of type string.',
        ];

        yield 'null constructor argument with serializedName attribute' => [
            'url' => '/payments',
            'json' => ['type' => null],
            'violations' => [
                'type' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'paymentType: This value should be of type string.',
        ];

        yield 'constructor argument of a wrong type with serializedName attribute' => [
            'url' => '/payments',
            'json' => ['type' => 123],
            'violations' => [
                'type' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'paymentType: This value should be of type string.',
        ];

        yield 'missing constructor argument in input DTO with serializedName attribute' => [
            'url' => '/payments-dto-with-constructor',
            'json' => [],
            'violations' => [
                'payment_kind' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'paymentType: This value should be of type string.',
        ];

        yield 'null constructor argument in input DTO with serializedName attribute' => [
            'url' => '/payments-dto-with-constructor',
            'json' => ['payment_kind' => null],
            'violations' => [
                'payment_kind' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'paymentType: This value should be of type string.',
        ];

        yield 'constructor argument of a wrong type in input DTO with serializedName attribute' => [
            'url' => '/payments-dto-with-constructor',
            'json' => ['payment_kind' => 123],
            'violations' => [
                'payment_kind' => [
                    'This value should be of type string.',
                ],
            ],
            'exceptionMessage' => 'paymentType: This value should be of type string.',
        ];

        yield 'Item not found by IRI' => [
            'url' => '/books',
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/2',
                'title' => 'some title',
                'weight' => 11,
            ],
            'violations' => [
                'printingHouse' => [
                    'Item not found for "/printing-houses/2".',
                ],
            ],
            'exceptionMessage' => 'printingHouse: This value should be of type PrintingHouse.',
        ];
    }

    /**
     * @see testBuildErrorResponseWhenInvalidFormat
     * @see testBuildExtendedErrorResponseWhenInvalidFormat
     */
    public static function provideDataForBuildErrorResponseWhenInvalidFormat(): iterable
    {
        yield 'Body is null' => [
            'body' => null,
        ];

        yield 'Body is empty string' => [
            'body' => '',
        ];

        yield 'Body is not a valid JSON' => [
            'body' => 'some invalid JSON',
        ];

        yield 'Body is malformed JSON' => [
            'body' => '{"some": "invalid" "json": "format"}',
        ];
    }

    /**
     * @see testDoNotBuildErrorResponse
     * @see testDoNotBuildExtendedErrorResponse
     */
    public static function provideDataForDoNotBuildErrorResponse(): iterable
    {
        yield 'exception not supported by builders' => [
            'url' => '/error-handler-dummies',
            'json' => [
                'dummyB' => 'some string',
            ],
            'exceptionClass' => DummyBException::class,
            'exceptionMessage' => 'This exception will NOT be handled by API Platform error builders',
        ];

        yield 'exception throw outside API Platform denormalizer' => [
            'url' => '/dummy-action',
            'json' => [],
            'exceptionClass' => NotNormalizableValueException::class,
            'exceptionMessage' => 'Exception supported by API Platform Builders, but thrown '
                . 'outside API Platform denormalization logic.',
        ];

        yield 'default error when supported exception and unknown exception message' => [
            'url' => '/error-handler-dummies',
            'json' => [
                'dummyA' => 'some string',
            ],
            'exceptionClass' => UnexpectedValueException::class,
            'exceptionMessage' => 'This exception will NOT be handled by API Platform error'
                . ' builders, because it message is not supported by them.',
        ];
    }

    #[DataProvider('provideDataForBuildErrorResponse')]
    public function testBuildErrorResponse(
        string $url,
        array $json,
        array $violations,
        string $exceptionMessage,
    ): void {
        $response = self::request('POST', $url, ['json' => $json]);

        $responseData = self::getResponseData($response);
        self::assertSame(400, $response->getStatusCode());
        self::assertArrayStructure(
            [
                'custom_code',
                'custom_message',
                'custom_time',
                'custom_violations' => [],
            ],
            $responseData
        );
        self::assertCount(\count($responseData['custom_violations']), $violations, 'Please arrange violations.');
        self::assertArraySubset(
            [
                'custom_code' => 123,
                'custom_message' => 'Validation failed.',
                'custom_violations' => $violations,
            ],
            $responseData
        );
    }

    public function testBuildErrorResponseTranslatesInvalidIriHint(): void
    {
        self::setUpClient(['environment' => 'overridden_violation_messages']);

        $response = self::request('POST', '/books', [
            'json' => [
                'category' => 'some invalid IRI',
                'description' => 'some description',
                'printingHouse' => '/printing-houses/1',
                'title' => 'some title',
                'weight' => 11,
            ],
        ]);

        $responseData = self::getResponseData($response);
        self::assertSame(400, $response->getStatusCode());
        self::assertArraySubset(
            [
                'custom_violations' => [
                    'category' => [
                        'Overridden: some invalid IRI is not a valid IRI.',
                    ],
                ],
            ],
            $responseData
        );
    }

    /**
     * The default catalogue renders these two hints exactly as Symfony phrases them, so asserting the
     * English output cannot tell a translated message apart from the raw hint. Overriding the catalogue
     * proves the value goes through the translator and that %iri% is substituted.
     */
    public function testBuildErrorResponseTranslatesIriHints(): void
    {
        self::setUpClient(['environment' => 'overridden_violation_messages']);

        $response = self::request('POST', '/books', [
            'json' => [
                'description' => 'some description',
                'printingHouse' => '/printing-houses/2',
                'title' => 'some title',
                'weight' => 11,
            ],
        ]);

        $responseData = self::getResponseData($response);
        self::assertSame(400, $response->getStatusCode());
        self::assertArraySubset(
            [
                'custom_violations' => [
                    'printingHouse' => [
                        'Overridden: nothing found at /printing-houses/2.',
                    ],
                ],
            ],
            $responseData
        );
    }

    #[DataProvider('provideDataForBuildErrorResponseWhenInvalidFormat')]
    public function testBuildErrorResponseWhenInvalidFormat(?string $body): void
    {
        $response = self::request('POST', '/books', [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => $body,
        ]);

        $responseData = self::getResponseData($response);
        self::assertSame(400, $response->getStatusCode());
        self::assertArrayStructure(
            [
                'custom_code',
                'custom_message',
                'custom_time',
                'custom_violations' => [],
            ],
            $responseData
        );
        self::assertArraySubset(
            [
                'custom_code' => 123,
                'custom_message' => 'Validation failed.',
                'custom_violations' => [
                    '' => [
                        'The input data is misformatted.',
                    ],
                ],
            ],
            $responseData
        );
    }

    #[DataProvider('provideDataForBuildErrorResponse')]
    public function testBuildExtendedErrorResponse(
        string $url,
        array $json,
        array $violations,
        string $exceptionMessage,
    ): void {
        $chainVerboseStrategy = self::getService(VerboseStrategyInterface::class);
        self::setPrivatePropertyValue($chainVerboseStrategy, 'verbose', true);

        $response = self::request('POST', $url, ['json' => $json]);

        $responseData = self::getResponseData($response);
        self::assertSame(400, $response->getStatusCode());
        self::assertArrayStructure(
            [
                'custom_code',
                'custom_exception' => [
                    'custom_class',
                    'custom_file',
                    'custom_line',
                    'custom_message',
                    'custom_trace' => [],
                ],
                'custom_message',
                'custom_time',
                'custom_violations' => [],
            ],
            $responseData
        );
        self::assertCount(\count($responseData['custom_violations']), $violations, 'Please arrange violations.');
        self::assertArraySubset(
            [
                'custom_code' => 123,
                'custom_exception' => [
                    'custom_message' => $exceptionMessage,
                ],
                'custom_message' => 'Validation failed.',
                'custom_violations' => $violations,
            ],
            $responseData
        );
    }

    #[DataProvider('provideDataForBuildErrorResponseWhenInvalidFormat')]
    public function testBuildExtendedErrorResponseWhenInvalidFormat(?string $body): void
    {
        $chainVerboseStrategy = self::getService(VerboseStrategyInterface::class);
        self::setPrivatePropertyValue($chainVerboseStrategy, 'verbose', true);

        $response = self::request('POST', '/books', [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => $body,
        ]);

        $responseData = self::getResponseData($response);
        self::assertSame(400, $response->getStatusCode());
        self::assertArrayStructure(
            [
                'custom_code',
                'custom_exception' => [
                    'custom_class',
                    'custom_file',
                    'custom_line',
                    'custom_message',
                    'custom_trace' => [],
                ],
                'custom_message',
                'custom_time',
                'custom_violations' => [],
            ],
            $responseData
        );
        self::assertArraySubset(
            [
                'custom_code' => 123,
                'custom_exception' => [
                    'custom_message' => 'Syntax error',
                ],
                'custom_message' => 'Validation failed.',
                'custom_violations' => [
                    '' => [
                        'The input data is misformatted.',
                    ],
                ],
            ],
            $responseData
        );
    }

    /**
     * @param class-string<\Throwable> $exceptionClass
     */
    #[DataProvider('provideDataForDoNotBuildErrorResponse')]
    public function testDoNotBuildErrorResponse(
        string $url,
        array $json,
        string $exceptionClass,
        string $exceptionMessage,
    ): void {
        $response = self::request('POST', $url, ['json' => $json]);

        $responseData = self::getResponseData($response);
        self::assertSame(500, $response->getStatusCode());
        self::assertArrayStructure(
            [
                'custom_code',
                'custom_message',
                'custom_time',
            ],
            $responseData
        );
        self::assertFalse(\array_key_exists('custom_violations', $responseData));
        self::assertArraySubset(
            [
                'custom_code' => 0,
                'custom_message' => 'Oops, something went wrong.',
            ],
            $responseData
        );
    }

    /**
     * @param class-string<\Throwable> $exceptionClass
     */
    #[DataProvider('provideDataForDoNotBuildErrorResponse')]
    public function testDoNotBuildExtendedErrorResponse(
        string $url,
        array $json,
        string $exceptionClass,
        string $exceptionMessage,
    ): void {
        $chainVerboseStrategy = self::getService(VerboseStrategyInterface::class);
        self::setPrivatePropertyValue($chainVerboseStrategy, 'verbose', true);

        $response = self::request('POST', $url, ['json' => $json]);

        $responseData = self::getResponseData($response);
        self::assertSame(500, $response->getStatusCode());
        self::assertArrayStructure(
            [
                'custom_code',
                'custom_exception' => [
                    'custom_class',
                    'custom_file',
                    'custom_line',
                    'custom_message',
                    'custom_trace' => [],
                ],
                'custom_message',
                'custom_time',
            ],
            $responseData
        );
        self::assertFalse(\array_key_exists('custom_violations', $responseData));
        self::assertArraySubset(
            [
                'custom_code' => 0,
                'custom_exception' => [
                    'custom_class' => $exceptionClass,
                    'custom_message' => $exceptionMessage,
                ],
                'custom_message' => 'Oops, something went wrong.',
            ],
            $responseData
        );
    }
}
