<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\InvalidData\Maker;

use Carbon\CarbonImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use EonX\EasyTest\InvalidData\Maker\InvalidDataMaker;
use EonX\EasyUtils\Common\Constraint\Alphanumeric;
use EonX\EasyUtils\Common\Constraint\AlphanumericHyphen;
use EonX\EasyUtils\Common\Constraint\DateInterval;
use EonX\EasyUtils\Common\Constraint\Decimal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Translation\Loader\PhpFileLoader;
use Symfony\Component\Translation\Loader\XliffFileLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\CardScheme;
use Symfony\Component\Validator\Constraints\Choice;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Country;
use Symfony\Component\Validator\Constraints\Currency;
use Symfony\Component\Validator\Constraints\Date;
use Symfony\Component\Validator\Constraints\DateTime;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\EqualTo;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\LessThan;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;
use Symfony\Component\Validator\Constraints\Luhn;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Positive;
use Symfony\Component\Validator\Constraints\PositiveOrZero;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Timezone;
use Symfony\Component\Validator\Constraints\Type;
use Symfony\Component\Validator\Constraints\Url;
use Symfony\Component\Validator\Constraints\Uuid;
use Symfony\Component\Validator\Validation;

final class InvalidDataMakerTest extends TestCase
{
    private const string EASY_UTILS_TRANSLATIONS = __DIR__ . '/../../../../Fixture/translations/validators.en.yaml';

    private string $defaultTimezone;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultTimezone = \date_default_timezone_get();
        \date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        \date_default_timezone_set($this->defaultTimezone);

        parent::tearDown();
    }

    /**
     * @see testItYieldsValuesThatTheEasyUtilsConstraintRejectsWithTheSameMessage
     */
    public static function provideEasyUtilsMethods(): iterable
    {
        yield 'yieldInvalidAlphanumeric' => [
            'method' => 'yieldInvalidAlphanumeric',
            'arguments' => [],
            'constraint' => new Alphanumeric(),
            'expectedCases' => [
                'someProperty is invalid alphanumeric value' => [
                    'invalid alphanumeric value',
                    'This value may only contain letters and numbers.',
                ],
            ],
        ];

        yield 'yieldInvalidAlphanumericHyphen' => [
            'method' => 'yieldInvalidAlphanumericHyphen',
            'arguments' => [],
            'constraint' => new AlphanumericHyphen(),
            'expectedCases' => [
                'someProperty is invalid alphanumeric hyphen value' => [
                    'invalid alphanumeric-hyphen value',
                    'This value may only contain letters, numbers, and hyphens.',
                ],
            ],
        ];

        yield 'yieldInvalidDateInterval' => [
            'method' => 'yieldInvalidDateInterval',
            'arguments' => [],
            'constraint' => new DateInterval(),
            'expectedCases' => [
                'someProperty is invalid date interval' => [
                    'invalid-date-interval',
                    'This value is not a valid DateInterval.',
                ],
            ],
        ];

        yield 'yieldInvalidFloat' => [
            'method' => 'yieldInvalidFloat',
            'arguments' => [2, 4, 5],
            'constraint' => new Decimal(minPrecision: 2, maxPrecision: 4),
            'expectedCases' => [
                'someProperty has higher precision' => [
                    5.33333,
                    'This value is not a valid decimal or integer number, has less than 2 '
                    . 'or more than 4 digits in precision.',
                ],
                'someProperty has lower precision' => [
                    5.3,
                    'This value is not a valid decimal or integer number, has less than 2 '
                    . 'or more than 4 digits in precision.',
                ],
            ],
        ];

        yield 'yieldInvalidFloat with the lowest precision' => [
            'method' => 'yieldInvalidFloat',
            'arguments' => [1, 2],
            'constraint' => new Decimal(minPrecision: 1, maxPrecision: 2),
            'expectedCases' => [
                'someProperty has higher precision' => [
                    0.333,
                    'This value is not a valid decimal or integer number, has less than 1 '
                    . 'or more than 2 digits in precision.',
                ],
            ],
        ];
    }

    /**
     * @see testItYieldsValuesThatTheConstraintRejectsWithTheSameMessage
     */
    public static function provideMethods(): iterable
    {
        yield 'yieldBlankString' => [
            'method' => 'yieldBlankString',
            'arguments' => [],
            'constraint' => new NotBlank(),
            'expectedCases' => [
                'someProperty is blank' => ['', 'This value should not be blank.'],
            ],
        ];

        yield 'yieldEmptyArray' => [
            'method' => 'yieldEmptyArray',
            'arguments' => [],
            'constraint' => new Count(min: 1),
            'expectedCases' => [
                'someProperty has too few elements in the array' => [
                    [],
                    'This collection should contain 1 element or more.',
                ],
            ],
        ];

        yield 'yieldIntegerGreaterThanGiven' => [
            'method' => 'yieldIntegerGreaterThanGiven',
            'arguments' => [10],
            'constraint' => new LessThanOrEqual(10),
            'expectedCases' => [
                'someProperty has greater value' => [11, 'This value should be less than or equal to 10.'],
            ],
        ];

        yield 'yieldIntegerGreaterThanOrEqualToGiven' => [
            'method' => 'yieldIntegerGreaterThanOrEqualToGiven',
            'arguments' => [10],
            'constraint' => new LessThan(10),
            'expectedCases' => [
                'someProperty has greater value' => [11, 'This value should be less than 10.'],
                'someProperty has equal value' => [10, 'This value should be less than 10.'],
            ],
        ];

        yield 'yieldInvalidChoice' => [
            'method' => 'yieldInvalidChoice',
            'arguments' => [],
            'constraint' => new Choice(choices: ['some-choice']),
            'expectedCases' => [
                'someProperty is not a valid choice' => [
                    'invalid-choice',
                    'The value you selected is not a valid choice.',
                ],
            ],
        ];

        yield 'yieldInvalidCountry' => [
            'method' => 'yieldInvalidCountry',
            'arguments' => [],
            'constraint' => new Country(),
            'expectedCases' => [
                'someProperty is invalid country' => ['invalid-country', 'This value is not a valid country.'],
            ],
        ];

        yield 'yieldInvalidCreditCardNumber' => [
            'method' => 'yieldInvalidCreditCardNumber',
            'arguments' => [],
            'constraint' => new CardScheme(schemes: CardScheme::VISA),
            'expectedCases' => [
                'someProperty is not a valid credit card number' => [
                    '1111222233334444',
                    'Unsupported card type or invalid card number.',
                ],
            ],
        ];

        yield 'yieldInvalidCurrencyCode' => [
            'method' => 'yieldInvalidCurrencyCode',
            'arguments' => [],
            'constraint' => new Currency(),
            'expectedCases' => [
                'someProperty is invalid currency' => [
                    'invalid-currency-code',
                    'This value is not a valid currency.',
                ],
            ],
        ];

        yield 'yieldInvalidDate' => [
            'method' => 'yieldInvalidDate',
            'arguments' => [],
            'constraint' => new Date(),
            'expectedCases' => [
                'someProperty is invalid date' => ['invalid-date', 'This value is not a valid date.'],
            ],
        ];

        yield 'yieldInvalidDateTime' => [
            'method' => 'yieldInvalidDateTime',
            'arguments' => [],
            'constraint' => new DateTime(),
            'expectedCases' => [
                'someProperty is invalid datetime' => ['invalid-datetime', 'This value is not a valid datetime.'],
            ],
        ];

        yield 'yieldInvalidEmail' => [
            'method' => 'yieldInvalidEmail',
            'arguments' => [],
            'constraint' => new Email(),
            'expectedCases' => [
                'someProperty is invalid email' => ['invalid-email', 'This value is not a valid email address.'],
            ],
        ];

        yield 'yieldInvalidExactLengthString' => [
            'method' => 'yieldInvalidExactLengthString',
            'arguments' => [3],
            'constraint' => new Length(exactly: 3),
            'expectedCases' => [
                'someProperty has length more than expected' => [
                    '1111',
                    'This value should have exactly 3 characters.',
                ],
                'someProperty has length less than expected' => [
                    '11',
                    'This value should have exactly 3 characters.',
                ],
            ],
        ];

        yield 'yieldInvalidTimezone' => [
            'method' => 'yieldInvalidTimezone',
            'arguments' => [],
            'constraint' => new Timezone(),
            'expectedCases' => [
                'someProperty is invalid timezone' => ['invalid-timezone', 'This value is not a valid timezone.'],
            ],
        ];

        yield 'yieldInvalidUrl' => [
            'method' => 'yieldInvalidUrl',
            'arguments' => [],
            'constraint' => new Url(requireTld: true),
            'expectedCases' => [
                'someProperty is invalid url' => ['some invalid url', 'This value is not a valid URL.'],
            ],
        ];

        yield 'yieldInvalidUuid' => [
            'method' => 'yieldInvalidUuid',
            'arguments' => [],
            'constraint' => new Uuid(),
            'expectedCases' => [
                'someProperty is invalid uuid' => ['some-invalid-uuid', 'This value is not a valid UUID.'],
            ],
        ];

        yield 'yieldNegativeNumber' => [
            'method' => 'yieldNegativeNumber',
            'arguments' => [],
            'constraint' => new PositiveOrZero(),
            'expectedCases' => [
                'someProperty has negative value' => [-1, 'This value should be either positive or zero.'],
            ],
        ];

        yield 'yieldNegativeOrZeroNumber' => [
            'method' => 'yieldNegativeOrZeroNumber',
            'arguments' => [],
            'constraint' => new Positive(),
            'expectedCases' => [
                'someProperty has negative value' => [-1, 'This value should be positive.'],
                'someProperty has zero value' => [0, 'This value should be positive.'],
            ],
        ];

        yield 'yieldNonDigitSymbols' => [
            'method' => 'yieldNonDigitSymbols',
            'arguments' => [],
            'constraint' => new Type('digit'),
            'expectedCases' => [
                'someProperty has non-digit symbols' => ['111-aaa', 'This value should be of type digit.'],
            ],
        ];

        yield 'yieldNonLuhnCreditCardNumber' => [
            'method' => 'yieldNonLuhnCreditCardNumber',
            'arguments' => [],
            'constraint' => new Luhn(),
            'expectedCases' => [
                'someProperty do not pass the Luhn algorithm' => ['4388576018402626', 'Invalid card number.'],
            ],
        ];

        yield 'yieldNotEqualTo' => [
            'method' => 'yieldNotEqualTo',
            'arguments' => ['some-value'],
            'constraint' => new EqualTo('some-value'),
            'expectedCases' => [
                'someProperty is not equal to some-value' => [
                    'not-equal-tosome-value',
                    'This value should be equal to "some-value".',
                ],
            ],
        ];

        yield 'yieldOutOfRangeNumber' => [
            'method' => 'yieldOutOfRangeNumber',
            'arguments' => [5, 10],
            'constraint' => new Range(min: 5, max: 10),
            'expectedCases' => [
                'someProperty is out of range (above)' => [11, 'This value should be between 5 and 10.'],
                'someProperty is out of range (below)' => [4, 'This value should be between 5 and 10.'],
            ],
        ];

        yield 'yieldTooLongString' => [
            'method' => 'yieldTooLongString',
            'arguments' => [3],
            'constraint' => new Length(max: 3),
            'expectedCases' => [
                'someProperty is too long' => [
                    'gggg',
                    'This value is too long. It should have 3 characters or less.',
                ],
            ],
        ];

        yield 'yieldTooShortString' => [
            'method' => 'yieldTooShortString',
            'arguments' => [3],
            'constraint' => new Length(min: 3),
            'expectedCases' => [
                'someProperty is too short' => [
                    'gg',
                    'This value is too short. It should have 3 characters or more.',
                ],
            ],
        ];

        yield 'yieldTooShortString with one character' => [
            'method' => 'yieldTooShortString',
            'arguments' => [1],
            'constraint' => new Length(min: 1),
            'expectedCases' => [
                'someProperty is too short' => [
                    '',
                    'This value is too short. It should have 1 character or more.',
                ],
            ],
        ];
    }

    #[DataProvider('provideMethods')]
    public function testItYieldsValuesThatTheConstraintRejectsWithTheSameMessage(
        string $method,
        array $arguments,
        Constraint $constraint,
        array $expectedCases,
    ): void {
        self::assertInvalidDataMatchesConstraint($method, $arguments, $constraint, $expectedCases);
    }

    #[DataProvider('provideEasyUtilsMethods')]
    #[RunInSeparateProcess]
    public function testItYieldsValuesThatTheEasyUtilsConstraintRejectsWithTheSameMessage(
        string $method,
        array $arguments,
        Constraint $constraint,
        array $expectedCases,
    ): void {
        InvalidDataMaker::addTranslations(self::EASY_UTILS_TRANSLATIONS);

        self::assertInvalidDataMatchesConstraint($method, $arguments, $constraint, $expectedCases);
    }

    public function testYieldArrayCollectionWithFewerItems(): void
    {
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldArrayCollectionWithFewerItems(3));

        self::assertEquals(
            [
                'someProperty has too few elements in the collection' => [
                    'data' => [
                        'someProperty' => new ArrayCollection([null, null]),
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'This collection should contain 3 elements or more.',
                ],
            ],
            $result
        );
    }

    public function testYieldArrayCollectionWithMoreItemsReturnsTheMessageOfTheMaximum(): void
    {
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldArrayCollectionWithMoreItems(2));

        self::assertSame(['someProperty has too many elements in the collection'], \array_keys($result));
        self::assertInstanceOf(
            ArrayCollection::class,
            $result['someProperty has too many elements in the collection']['data']['someProperty']
        );
        self::assertSame(
            'This collection should contain 2 elements or less.',
            $result['someProperty has too many elements in the collection']['validationErrorMessage']
        );
    }

    public function testYieldArrayWithFewerItems(): void
    {
        $sut = InvalidDataMaker::make('someProperty')
            ->propertyPath('someProperty');

        $result = \iterator_to_array($sut->yieldArrayWithFewerItems(3));

        $expectedMessage = 'This collection should contain 3 elements or more.';
        self::assertSame(
            [
                'someProperty has too few elements in the array' => [
                    'data' => [
                        'someProperty' => [null, null],
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => $expectedMessage,
                ],
            ],
            $result
        );
        self::assertConstraintRejects(new Count(min: 3), [null, null], $expectedMessage);
    }

    public function testYieldArrayWithMoreItems(): void
    {
        $sut = InvalidDataMaker::make('someProperty')
            ->propertyPath('someProperty');

        $result = \iterator_to_array($sut->yieldArrayWithMoreItems(1, 'some-item'));

        $expectedMessage = 'This collection should contain 1 element or less.';
        self::assertSame(
            [
                'someProperty has too many elements in the array' => [
                    'data' => [
                        'someProperty' => ['some-item', 'some-item'],
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => $expectedMessage,
                ],
            ],
            $result
        );
        self::assertConstraintRejects(new Count(max: 1), ['some-item', 'some-item'], $expectedMessage);
    }

    public function testYieldArrayWithMoreItemsReturnsNullItemsByDefault(): void
    {
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldArrayWithMoreItems(1));

        self::assertSame(
            ['someProperty' => [null, null]],
            $result['someProperty has too many elements in the array']['data']
        );
    }

    public function testYieldDateTimeLessThanOrEqualRelatedProperty(): void
    {
        CarbonImmutable::setTestNow('2035-01-02 03:04:05');
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldDateTimeLessThanOrEqualRelatedProperty('relatedProperty'));

        $expectedMessage = 'This value should be greater than or equal to "2035-01-02T03:04:05+00:00".';
        self::assertSame(
            [
                'someProperty has less datetime than relatedProperty' => [
                    'data' => [
                        'someProperty' => '2035-01-02T03:04:04+00:00',
                        'relatedProperty' => '2035-01-02T03:04:05+00:00',
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => $expectedMessage,
                ],
            ],
            $result
        );
        self::assertConstraintRejects(
            new GreaterThanOrEqual('2035-01-02T03:04:05+00:00'),
            '2035-01-02T03:04:04+00:00',
            $expectedMessage
        );
    }

    public function testYieldDateTimeLessThanOrEqualToNow(): void
    {
        CarbonImmutable::setTestNow('2035-01-02 03:04:05');
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldDateTimeLessThanOrEqualToNow());

        self::assertSame(
            [
                'someProperty has less datetime' => [
                    'someProperty' => '2035-01-02T03:04:04+00:00',
                ],
                'someProperty has equal datetime' => [
                    'someProperty' => '2035-01-02T03:04:05+00:00',
                ],
            ],
            \array_map(static fn(array $case): array => $case['data'], $result)
        );
        self::assertSame(['someProperty', 'someProperty'], \array_column($result, 'propertyPath'));

        foreach ($result as $case) {
            self::assertStringStartsWith('This value should be greater than ', $case['validationErrorMessage']);
        }
    }

    public function testYieldDateTimeLessThanRelatedProperty(): void
    {
        CarbonImmutable::setTestNow('2035-01-02 03:04:05');
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldDateTimeLessThanRelatedProperty('relatedProperty'));

        $expectedMessage = 'This value should be greater than "2035-01-02T03:04:05+00:00".';
        self::assertSame(
            [
                'someProperty has less datetime than relatedProperty' => [
                    'data' => [
                        'someProperty' => '2035-01-02T03:04:04+00:00',
                        'relatedProperty' => '2035-01-02T03:04:05+00:00',
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => $expectedMessage,
                ],
            ],
            $result
        );
        self::assertConstraintRejects(
            new GreaterThan('2035-01-02T03:04:05+00:00'),
            '2035-01-02T03:04:04+00:00',
            $expectedMessage
        );
    }

    public function testYieldEmptyArrayCollection(): void
    {
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->yieldEmptyArrayCollection());

        self::assertEquals(
            [
                'someProperty has too few elements in the collection' => [
                    'data' => [
                        'someProperty' => new ArrayCollection(),
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'This collection should contain 1 element or more.',
                ],
            ],
            $result
        );
    }

    private static function assertConstraintRejects(
        Constraint $constraint,
        mixed $value,
        string $expectedMessage,
    ): void {
        $translator = new Translator('en');
        $translator->addLoader('xlf', new XliffFileLoader());
        $translator->addResource(
            'xlf',
            \dirname((string) new ReflectionClass(Validation::class)->getFileName())
            . '/Resources/translations/validators.en.xlf',
            'en'
        );
        $translator->addLoader('php', new PhpFileLoader());
        $translator->addResource(
            'php',
            \dirname((string) new ReflectionClass(Alphanumeric::class)->getFileName(), 4)
            . '/bundle/translations/validators.en.php',
            'en'
        );

        $violations = Validation::createValidatorBuilder()
            ->setTranslator($translator)
            ->getValidator()
            ->validate($value, $constraint);

        self::assertCount(1, $violations);
        self::assertSame($expectedMessage, $violations->get(0)->getMessage());
    }

    private static function assertInvalidDataMatchesConstraint(
        string $method,
        array $arguments,
        Constraint $constraint,
        array $expectedCases,
    ): void {
        $sut = InvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($sut->{$method}(...$arguments));

        self::assertSame(\array_keys($expectedCases), \array_keys($result));

        foreach ($expectedCases as $caseName => [$expectedValue, $expectedMessage]) {
            self::assertSame(
                [
                    'data' => [
                        'someProperty' => $expectedValue,
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => $expectedMessage,
                ],
                $result[$caseName]
            );
            self::assertConstraintRejects($constraint, $expectedValue, $expectedMessage);
        }
    }
}
