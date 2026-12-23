<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Common\Type;

use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\ConversionException;
use EonX\EasyDoctrine\Common\Type\IntegerNumberType;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\Math\ValueObject\Number;
use PHPUnit\Framework\Attributes\DataProvider;

final class IntegerNumberTypeTest extends AbstractUnitTestCase
{
    /**
     * @see testConvertToDatabaseValueSucceeds
     */
    public static function provideConvertToDatabaseValues(): iterable
    {
        yield 'Null' => [
            'value' => null,
            'expectedValue' => null,
        ];

        yield 'Number' => [
            'value' => new Number('123456789012345678'),
            'expectedValue' => '123456789012345678',
        ];
    }

    /**
     * @see testConvertToPhpValueSucceeds
     */
    public static function provideConvertToPhpValues(): iterable
    {
        yield 'Null' => [
            'value' => null,
            'expectedValue' => null,
        ];

        yield 'Integer' => [
            'value' => 123,
            'expectedValue' => '123',
        ];

        yield 'String' => [
            'value' => '123456789012345678',
            'expectedValue' => '123456789012345678',
        ];
    }

    #[DataProvider('provideConvertToDatabaseValues')]
    public function testConvertToDatabaseValueSucceeds(?Number $value, ?string $expectedValue): void
    {
        $type = new IntegerNumberType();

        $result = $type->convertToDatabaseValue($value, self::makeSqlitePlatform());

        self::assertSame($expectedValue, $result);
    }

    public function testConvertToDatabaseValueThrowsConversionException(): void
    {
        $type = new IntegerNumberType();
        $this->expectException(ConversionException::class);
        $this->expectExceptionMessage(\sprintf(
            'Could not convert PHP value 123 to type %s. Expected one of the following types: null, %s',
            IntegerNumberType::class,
            Number::class
        ));

        $type->convertToDatabaseValue(123, self::makeSqlitePlatform());
    }

    #[DataProvider('provideConvertToPhpValues')]
    public function testConvertToPhpValueSucceeds(int|string|null $value, ?string $expectedValue): void
    {
        $type = new IntegerNumberType();

        $result = $type->convertToPHPValue($value, self::makeSqlitePlatform());

        self::assertSame($expectedValue, $result === null ? null : (string) $result);
    }

    public function testGetNameSucceeds(): void
    {
        $type = new IntegerNumberType();

        $result = $type->getName();

        self::assertSame('integer_number', $result);
    }

    public function testGetSqlDeclarationSucceeds(): void
    {
        $type = new IntegerNumberType();

        $result = $type->getSQLDeclaration([], new PostgreSQLPlatform());

        self::assertSame('BIGINT', $result);
    }
}
