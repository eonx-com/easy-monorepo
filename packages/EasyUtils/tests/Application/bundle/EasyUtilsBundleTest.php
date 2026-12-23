<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Application\Bundle;

use Closure;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use EonX\EasyUtils\Common\Constraint\Abn;
use EonX\EasyUtils\Common\Constraint\Alphanumeric;
use EonX\EasyUtils\Common\Constraint\AlphanumericHyphen;
use EonX\EasyUtils\Common\Constraint\DateInterval;
use EonX\EasyUtils\Common\Constraint\Decimal;
use EonX\EasyUtils\Common\Constraint\Integer;
use EonX\EasyUtils\CreditCard\Validator\CreditCardNumberValidatorInterface;
use EonX\EasyUtils\Csv\Parser\CsvWithHeadersParserInterface;
use EonX\EasyUtils\Csv\Provider\FromFileCsvContentsProvider;
use EonX\EasyUtils\Math\Constraint\NumberGreaterOrEqual;
use EonX\EasyUtils\Math\Constraint\NumberLessOrEqual;
use EonX\EasyUtils\Math\Constraint\NumberPositiveOrZero;
use EonX\EasyUtils\Math\Helper\MathHelperInterface;
use EonX\EasyUtils\Math\ValueObject\Number;
use EonX\EasyUtils\SensitiveData\Sanitizer\SensitiveDataSanitizerInterface;
use EonX\EasyUtils\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyUtils\Tests\Fixture\App\Enum\ThemeColor;
use EonX\EasyUtils\Tests\Fixture\App\ValueObject\Customer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use RuntimeException;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class EasyUtilsBundleTest extends AbstractApplicationTestCase
{
    use PrivatePropertyAccessTrait;

    /**
     * @see testDefaultConstraintMessageIsTranslated
     */
    public static function provideConstraintsWithInvalidValues(): iterable
    {
        yield 'Abn' => [
            'constraint' => new Abn(),
            'value' => '53004085615',
            'expectedMessage' => 'This field must be an 11-digit string '
                . 'representing a valid Australian Business Number.',
        ];

        yield 'Alphanumeric' => [
            'constraint' => new Alphanumeric(),
            'value' => 'some-value',
            'expectedMessage' => 'This value may only contain letters and numbers.',
        ];

        yield 'AlphanumericHyphen' => [
            'constraint' => new AlphanumericHyphen(),
            'value' => 'some value',
            'expectedMessage' => 'This value may only contain letters, numbers, and hyphens.',
        ];

        yield 'DateInterval' => [
            'constraint' => new DateInterval(),
            'value' => '1 day',
            'expectedMessage' => 'This value is not a valid DateInterval.',
        ];

        yield 'Decimal' => [
            'constraint' => new Decimal(minPrecision: 1, maxPrecision: 2),
            'value' => '1.234',
            'expectedMessage' => 'This value is not a valid decimal or integer number, '
                . 'has less than 1 or more than 2 digits in precision.',
        ];

        yield 'Integer' => [
            'constraint' => new Integer(),
            'value' => '1.5',
            'expectedMessage' => 'This value should be of type integer.',
        ];

        yield 'NumberGreaterOrEqual' => [
            'constraint' => new NumberGreaterOrEqual(2000),
            'value' => new Number(1000),
            'expectedMessage' => 'This value should be greater than or equal to 20.',
        ];

        yield 'NumberLessOrEqual' => [
            'constraint' => new NumberLessOrEqual(1000),
            'value' => new Number(2000),
            'expectedMessage' => 'This value should be less than or equal to 10.',
        ];

        yield 'NumberPositiveOrZero' => [
            'constraint' => new NumberPositiveOrZero(),
            'value' => new Number(-1),
            'expectedMessage' => 'This value should be positive or zero.',
        ];
    }

    /**
     * @see testMathHelperUsesConfig
     */
    public static function provideMathCalculations(): iterable
    {
        yield 'round_precision and format separators' => [
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('1234.5'),
            'expectedResult' => '1 234,50',
        ];

        yield 'round_mode' => [
            'calculate' => static fn(MathHelperInterface $math): string => $math->round('2.5', 0),
            'expectedResult' => '3',
        ];

        yield 'Mode argument is used instead of round_mode' => [
            'calculate' => static fn(MathHelperInterface $math): string => $math->round(
                '2.5',
                0,
                \PHP_ROUND_HALF_DOWN
            ),
            'expectedResult' => '2',
        ];
    }

    /**
     * @see testStringTrimmerTrimsDenormalizedData
     */
    public static function provideStringTrimmerEnvironments(): iterable
    {
        yield 'Disabled by default' => [
            'environment' => 'test',
            'expectedResult' => [
                'name' => ' Nathan ',
                'password' => ' secret ',
            ],
        ];

        yield 'Enabled' => [
            'environment' => 'test_string_trimmer_enabled',
            'expectedResult' => [
                'name' => 'Nathan',
                'password' => 'secret',
            ],
        ];

        yield 'Enabled with except keys' => [
            'environment' => 'test_string_trimmer_except_keys',
            'expectedResult' => [
                'name' => 'Nathan',
                'password' => ' secret ',
            ],
        ];
    }

    public function testBootKernelThrowsExceptionWhenRoundPrecisionIsNotInteger(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Invalid type for path "easy_utils.math.round_precision".');

        self::bootKernel([
            'environment' => 'test_math_invalid',
        ]);
    }

    public function testCreditCardNumberValidatorIsRegistered(): void
    {
        $sut = self::getService(CreditCardNumberValidatorInterface::class);

        $result = $sut->isCreditCardNumberValid('4242 4242 4242 4242');

        self::assertTrue($result);
    }

    public function testCsvWithHeadersParserIsRegistered(): void
    {
        $sut = self::getService(CsvWithHeadersParserInterface::class);

        $result = $sut->parse(
            new FromFileCsvContentsProvider(__DIR__ . '/../../Fixture/Csv/missing_value_for_required_header.csv')
        );

        self::assertSame(
            [
                [
                    'aHeader' => 'aValue',
                    'header1' => 'value1',
                    'header2' => 'value2',
                    'header3' => 'value3',
                    'header4' => 'value4',
                ],
            ],
            [...$result]
        );
    }

    #[DataProvider('provideConstraintsWithInvalidValues')]
    public function testDefaultConstraintMessageIsTranslated(
        Constraint $constraint,
        mixed $value,
        string $expectedMessage,
    ): void {
        $validator = self::getService(ValidatorInterface::class);

        $result = $validator->validate($value, $constraint);

        self::assertCount(1, $result);
        self::assertSame($expectedMessage, $result->get(0)->getMessage());
    }

    public function testForBuildEnvVarIsEmptyStringWhenItIsNotDefined(): void
    {
        $result = self::getContainer()->getParameter('build_token');

        self::assertSame('', $result);
    }

    #[WithEnvironmentVariable('EASY_UTILS_TEST_BUILD_TOKEN', 'some-token')]
    public function testForBuildEnvVarIsResolvedWhenItIsDefined(): void
    {
        $result = self::getContainer()->getParameter('build_token');

        self::assertSame('some-token', $result);
    }

    /**
     * @param \Closure(\EonX\EasyUtils\Math\Helper\MathHelperInterface): string $calculate
     */
    #[DataProvider('provideMathCalculations')]
    public function testMathHelperUsesConfig(Closure $calculate, string $expectedResult): void
    {
        self::bootKernel([
            'environment' => 'test_math_configured',
        ]);
        $sut = self::getService(MathHelperInterface::class);

        $result = $calculate($sut);

        self::assertSame($expectedResult, $result);
    }

    public function testMathHelperUsesConfiguredScale(): void
    {
        self::bootKernel([
            'environment' => 'test_math_configured',
        ]);
        $sut = self::getService(MathHelperInterface::class);

        $result = self::getPrivatePropertyValue($sut, 'scale');

        self::assertSame(3, $result);
    }

    #[WithEnvironmentVariable('EASY_UTILS_TEST_THEME_COLOR', 'dark')]
    public function testNullableEnumEnvVarIsResolvedToEnumCase(): void
    {
        $result = self::getContainer()->getParameter('theme_color');

        self::assertSame(ThemeColor::Dark, $result);
    }

    #[WithEnvironmentVariable('EASY_UTILS_TEST_THEME_COLOR', '')]
    public function testNullableEnumEnvVarIsResolvedToNullWhenItIsEmpty(): void
    {
        $result = self::getContainer()->getParameter('theme_color');

        self::assertNull($result);
    }

    public function testSensitiveDataSanitizerIsNotRegisteredWhenItIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_sanitizer_disabled',
        ]);

        self::assertFalse(self::getContainer()->has(SensitiveDataSanitizerInterface::class));
    }

    public function testSensitiveDataSanitizerKeepsCardNumberWithoutDefaultStringSanitizers(): void
    {
        self::bootKernel([
            'environment' => 'test_sanitizer_without_string_sanitizers',
        ]);
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize([
            'note' => 'Card 4242424242424242',
            'password' => 'secret',
        ]);

        self::assertSame(
            [
                'note' => 'Card 4242424242424242',
                'password' => '*REDACTED*',
            ],
            $result
        );
    }

    public function testSensitiveDataSanitizerKeepsObjectWithoutDefaultObjectTransformers(): void
    {
        self::bootKernel([
            'environment' => 'test_sanitizer_without_object_transformers',
        ]);
        $customer = new Customer('Nathan', 'secret');
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize($customer);

        self::assertSame($customer, $result);
    }

    public function testSensitiveDataSanitizerMasksJwtBeforeCardNumberInIt(): void
    {
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize('Token eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxIn0.-4242424242424242- expired');

        self::assertSame('Token *REDACTED* expired', $result);
    }

    public function testSensitiveDataSanitizerUsesConfiguredKeysAndMaskPattern(): void
    {
        self::bootKernel([
            'environment' => 'test_sanitizer_configured',
        ]);
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize([
            'customer_reference' => 'some-reference',
            'name' => 'Nathan',
        ]);

        self::assertSame(
            [
                'customer_reference' => '[hidden]',
                'name' => 'Nathan',
            ],
            $result
        );
    }

    public function testSensitiveDataSanitizerUsesCustomObjectTransformer(): void
    {
        self::bootKernel([
            'environment' => 'test_sanitizer_custom_services',
        ]);
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize(new Customer('Nathan', 'secret'));

        self::assertEquals(new Customer('Nathan', '*REDACTED*'), $result);
    }

    public function testSensitiveDataSanitizerUsesCustomStringSanitizer(): void
    {
        self::bootKernel([
            'environment' => 'test_sanitizer_custom_services',
        ]);
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize('Call 555-0100');

        self::assertSame('Call *REDACTED*', $result);
    }

    public function testSensitiveDataSanitizerUsesDefaults(): void
    {
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        $result = $sut->sanitize([
            'customer' => new Customer('Nathan', 'secret'),
            'note' => 'Card 4242424242424242',
        ]);

        self::assertSame(
            [
                'customer' => [
                    'name' => 'Nathan',
                    'password' => '*REDACTED*',
                ],
                'note' => 'Card 424242*REDACTED*4242',
            ],
            $result
        );
    }

    public function testSensitiveDataSanitizerUsesThrowableTransformerBeforeDefaultTransformer(): void
    {
        $sut = self::getService(SensitiveDataSanitizerInterface::class);

        /** @var array $result */
        $result = $sut->sanitize(new RuntimeException('Card 4242424242424242'));

        self::assertSame('Card 424242*REDACTED*4242', $result['message']);
    }

    #[DataProvider('provideStringTrimmerEnvironments')]
    public function testStringTrimmerTrimsDenormalizedData(string $environment, array $expectedResult): void
    {
        self::bootKernel([
            'environment' => $environment,
        ]);
        /** @var \Symfony\Component\Serializer\Normalizer\DenormalizerInterface $denormalizer */
        $denormalizer = self::getService(DenormalizerInterface::class);

        $result = $denormalizer->denormalize([
            'name' => ' Nathan ',
            'password' => ' secret ',
        ], 'string[]');

        self::assertSame($expectedResult, $result);
    }
}
