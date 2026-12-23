<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Validator;

use EonX\EasyUtils\Math\Constraint\Number as NumberConstraint;
use EonX\EasyUtils\Math\Validator\NumberValidator;
use EonX\EasyUtils\Math\ValueObject\Number;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Validation;

final class NumberValidatorTest extends AbstractUnitTestCase
{
    /**
     * @see testValidateSucceedsWithValidValue
     */
    public static function provideValidValues(): iterable
    {
        yield 'Number' => [new Number('12345')];
        yield 'Empty string' => [''];
        yield 'Null' => [null];
    }

    public function testValidateFailsWhenRawValueViolatesNestedConstraint(): void
    {
        $validator = Validation::createValidator();

        $result = $validator->validate(new Number('123456'), self::createConstraint());

        self::assertCount(1, $result);
        $violation = $result->get(0);
        self::assertSame('some-message', $violation->getMessage());
        self::assertSame('123456', $violation->getInvalidValue());
    }

    public function testValidateFailsWithValueOfUnexpectedType(): void
    {
        $validator = Validation::createValidator();

        $result = $validator->validate('123', self::createConstraint());

        self::assertCount(1, $result);
        $violation = $result->get(0);
        self::assertSame(
            \sprintf('This value should be of type %s.', Number::class),
            $violation->getMessage()
        );
    }

    #[DataProvider('provideValidValues')]
    public function testValidateSucceedsWithValidValue(mixed $value): void
    {
        $validator = Validation::createValidator();

        $result = $validator->validate($value, self::createConstraint());

        self::assertCount(0, $result);
    }

    public function testValidateThrowsExceptionWithUnexpectedConstraint(): void
    {
        $sut = new NumberValidator();
        $this->expectException(UnexpectedTypeException::class);
        $this->expectExceptionMessage(\sprintf('Expected argument of type "%s"', NumberConstraint::class));

        $sut->validate(new Number('123'), new NotBlank());
    }

    private static function createConstraint(): NumberConstraint
    {
        $constraint = new ReflectionClass(NumberConstraint::class)
            ->newInstanceWithoutConstructor();
        $constraint->constraints = [new Length(max: 5, maxMessage: 'some-message')];
        $constraint->groups = [Constraint::DEFAULT_GROUP];

        return $constraint;
    }
}
