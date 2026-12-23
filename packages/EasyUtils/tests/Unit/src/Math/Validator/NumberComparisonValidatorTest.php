<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Validator;

use EonX\EasyUtils\Math\Constraint\NumberGreaterOrEqual;
use EonX\EasyUtils\Math\Constraint\NumberLessOrEqual;
use EonX\EasyUtils\Math\Constraint\NumberPositiveOrZero;
use EonX\EasyUtils\Math\ValueObject\Number;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validation;

final class NumberComparisonValidatorTest extends AbstractUnitTestCase
{
    /**
     * @see testValidateFailsWithInvalidValue
     */
    public static function provideInvalidValues(): iterable
    {
        yield 'Less than minimum' => [
            'value' => new Number(1050),
            'constraint' => new NumberGreaterOrEqual(2000),
            'expectedMessage' => 'number.should_be_greater_or_equal',
            'expectedValue' => '10.50',
            'expectedComparedValue' => '20',
        ];

        yield 'Greater than maximum' => [
            'value' => new Number(2050),
            'constraint' => new NumberLessOrEqual(new Number(1000)),
            'expectedMessage' => 'number.should_be_less_or_equal',
            'expectedValue' => '20.50',
            'expectedComparedValue' => '10',
        ];

        yield 'Negative' => [
            'value' => new Number(-1),
            'constraint' => new NumberPositiveOrZero(),
            'expectedMessage' => 'number.should_be_positive_or_zero',
            'expectedValue' => '-1',
            'expectedComparedValue' => '0',
        ];
    }

    /**
     * @see testValidateSucceedsWithValidValue
     */
    public static function provideValidValues(): iterable
    {
        yield 'Equal to minimum' => [
            'value' => new Number(1000),
            'constraint' => new NumberGreaterOrEqual(1000),
        ];

        yield 'Greater than minimum' => [
            'value' => new Number(1001),
            'constraint' => new NumberGreaterOrEqual(1000),
        ];

        yield 'Equal to maximum' => [
            'value' => new Number(1000),
            'constraint' => new NumberLessOrEqual(1000),
        ];

        yield 'Less than maximum' => [
            'value' => new Number(999),
            'constraint' => new NumberLessOrEqual(1000),
        ];

        yield 'Zero' => [
            'value' => new Number(0),
            'constraint' => new NumberPositiveOrZero(),
        ];

        yield 'Positive' => [
            'value' => new Number(1),
            'constraint' => new NumberPositiveOrZero(),
        ];

        yield 'Null' => [
            'value' => null,
            'constraint' => new NumberPositiveOrZero(),
        ];
    }

    public function testValidateDoesNotFormatValuesAsMoneyWhenIsMoneyIsFalse(): void
    {
        $validator = Validation::createValidator();
        $constraint = new NumberGreaterOrEqual(2000, isMoney: false);

        $result = $validator->validate(new Number(1050), $constraint);

        self::assertCount(1, $result);
        $parameters = $result->get(0)
            ->getParameters();
        self::assertSame('1050', $parameters['{{ value }}']);
        self::assertSame('2000', $parameters['{{ compared_value }}']);
    }

    #[DataProvider('provideInvalidValues')]
    public function testValidateFailsWithInvalidValue(
        Number $value,
        Constraint $constraint,
        string $expectedMessage,
        string $expectedValue,
        string $expectedComparedValue,
    ): void {
        $validator = Validation::createValidator();

        $result = $validator->validate($value, $constraint);

        self::assertCount(1, $result);
        $violation = $result->get(0);
        self::assertSame($expectedMessage, $violation->getMessage());
        self::assertSame($expectedValue, $violation->getParameters()['{{ value }}']);
        self::assertSame($expectedComparedValue, $violation->getParameters()['{{ compared_value }}']);
    }

    public function testValidateSucceedsWhenLimitFromPropertyIsNull(): void
    {
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
        $object = new class (new Number(1000)) {
            public function __construct(
                #[NumberGreaterOrEqual(propertyPath: 'minimum')]
                #[NumberLessOrEqual(propertyPath: 'maximum')]
                public Number $amount,
                public ?Number $maximum = null,
                public ?Number $minimum = null,
            ) {}
        };

        $result = $validator->validate($object);

        self::assertCount(0, $result);
    }

    #[DataProvider('provideValidValues')]
    public function testValidateSucceedsWithValidValue(?Number $value, Constraint $constraint): void
    {
        $validator = Validation::createValidator();

        $result = $validator->validate($value, $constraint);

        self::assertCount(0, $result);
    }
}
