<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Constraint;

use EonX\EasyUtils\Common\Constraint\Abn;
use EonX\EasyUtils\Common\Constraint\Acn;
use EonX\EasyUtils\Common\Constraint\Alphanumeric;
use EonX\EasyUtils\Common\Constraint\AlphanumericHyphen;
use EonX\EasyUtils\Common\Constraint\DateInterval;
use EonX\EasyUtils\Common\Constraint\Decimal;
use EonX\EasyUtils\Common\Constraint\Integer;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Validation;

final class CommonConstraintsTest extends AbstractUnitTestCase
{
    /**
     * @see testValidatorFindsViolation
     */
    public static function provideConstraintsWithInvalidValues(): iterable
    {
        yield 'Abn' => [
            'constraint' => new Abn(message: 'some-message'),
            'value' => '53004085615',
            'expectedMessage' => 'some-message',
        ];

        yield 'Acn' => [
            'constraint' => new Acn(message: 'some-message'),
            'value' => '000000018',
            'expectedMessage' => 'some-message',
        ];

        yield 'Alphanumeric' => [
            'constraint' => new Alphanumeric(),
            'value' => 'some-value',
            'expectedMessage' => 'alphanumeric.not_valid',
        ];

        yield 'AlphanumericHyphen' => [
            'constraint' => new AlphanumericHyphen(),
            'value' => 'some value',
            'expectedMessage' => 'alphanumeric_hyphen.not_valid',
        ];

        yield 'DateInterval' => [
            'constraint' => new DateInterval(),
            'value' => '1 day',
            'expectedMessage' => 'date_interval.not_valid',
        ];

        yield 'Decimal' => [
            'constraint' => new Decimal(minPrecision: 1, maxPrecision: 2),
            'value' => '1.234',
            'expectedMessage' => 'decimal.not_valid',
        ];

        yield 'Integer' => [
            'constraint' => new Integer(),
            'value' => '1.5',
            'expectedMessage' => 'integer.not_valid',
        ];
    }

    #[DataProvider('provideConstraintsWithInvalidValues')]
    public function testValidatorFindsViolation(Constraint $constraint, string $value, string $expectedMessage): void
    {
        $validator = Validation::createValidator();

        $result = $validator->validate($value, $constraint);

        self::assertCount(1, $result);
        self::assertSame($expectedMessage, $result->get(0)->getMessage());
    }
}
