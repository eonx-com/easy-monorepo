<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Common\Type;

use Carbon\CarbonImmutable;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\DBAL\Platforms\MySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\ConversionException;
use EonX\EasyDoctrine\Common\Type\CarbonImmutableDateTimeMicrosecondsType;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(CarbonImmutableDateTimeMicrosecondsType::class)]
final class CarbonImmutableDateTimeMicrosecondsTypeTest extends AbstractUnitTestCase
{
    /**
     * @see testConvertToDatabaseValueSucceeds
     */
    public static function provideConvertToDatabaseValues(): iterable
    {
        yield 'null value' => [null, null];

        yield 'datetime value' => [
            new DateTimeImmutable('2022-01-01T10:00:00+00:00'),
            '2022-01-01 10:00:00.000000',
        ];

        yield 'datetime value with timezone' => [
            new CarbonImmutable('2022-01-01T10:00:00+09:00'),
            '2022-01-01 01:00:00.000000',
        ];

        yield 'mutable datetime value with timezone' => [
            new DateTime('2022-01-01T10:00:00+09:00'),
            '2022-01-01 01:00:00.000000',
        ];
    }

    /**
     * @see testConvertToPHPValueSucceeds
     */
    public static function provideConvertToPHPValues(): iterable
    {
        yield 'null value' => [null, null];

        yield 'DateTimeInterface object' => [
            new DateTimeImmutable('2022-01-01 10:00:00.12345'),
            new DateTimeImmutable('2022-01-01 10:00:00.12345'),
        ];

        yield 'datetime string with milliseconds' => [
            '2022-01-01 10:00:00.12345',
            new DateTimeImmutable('2022-01-01 10:00:00.12345', new DateTimeZone('UTC')),
        ];

        yield 'datetime string' => [
            '2022-01-01 10:00:00',
            new DateTimeImmutable('2022-01-01 10:00:00', new DateTimeZone('UTC')),
        ];

        yield 'datetime string with timezone' => [
            '2022-01-01T10:00:00+09:00',
            new DateTimeImmutable('2022-01-01 01:00:00.000000', new DateTimeZone('UTC')),
        ];
    }

    /**
     * @see testConvertToPHPValueUsesUtcWhenDefaultTimezoneIsDifferent
     */
    public static function provideDatabaseValues(): iterable
    {
        yield 'datetime string with milliseconds' => ['2022-01-01 10:00:00.123'];

        yield 'datetime string' => ['2022-01-01 10:00:00'];
    }

    /**
     * @see testGetSqlDeclarationSucceeds
     */
    public static function provideFieldDeclarationValues(): iterable
    {
        yield 'mysql' => [MySQLPlatform::class, [], 'DATETIME(6)'];

        yield 'mysql, with version = true' => [
            MySQLPlatform::class,
            [
                'version' => true,
            ],
            'TIMESTAMP',
        ];

        yield 'mysql, with version = false' => [
            MySQLPlatform::class,
            [
                'version' => false,
            ],
            'DATETIME(6)',
        ];

        yield 'postgresql' => [
            PostgreSQLPlatform::class,
            [],
            'TIMESTAMP(6) WITHOUT TIME ZONE',
        ];

        yield 'postgresql, with version = true' => [
            PostgreSQLPlatform::class,
            [
                'version' => true,
            ],
            'TIMESTAMP(6) WITHOUT TIME ZONE',
        ];

        yield 'postgresql, with version = false' => [
            PostgreSQLPlatform::class,
            [
                'version' => false,
            ],
            'TIMESTAMP(6) WITHOUT TIME ZONE',
        ];
    }

    #[DataProvider('provideConvertToDatabaseValues')]
    public function testConvertToDatabaseValueSucceeds(mixed $value, ?string $expectedValue = null): void
    {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $platform = self::makeSqlitePlatform();

        $databaseValue = $type->convertToDatabaseValue($value, $platform);

        self::assertSame($expectedValue, $databaseValue);
    }

    public function testConvertToDatabaseValueThrowsConversionException(): void
    {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $platform = self::makeSqlitePlatform();
        $value = 'some-ineligible-value';
        $this->expectException(ConversionException::class);
        $this->expectExceptionMessage("Could not convert PHP value 'some-ineligible-value' "
            . 'to type EonX\EasyDoctrine\Common\Type\CarbonImmutableDateTimeMicrosecondsType.');

        $type->convertToDatabaseValue($value, $platform);
    }

    public function testConvertToPHPValueReturnsSameCarbonImmutable(): void
    {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $value = new CarbonImmutable('2022-01-01 10:00:00');

        $result = $type->convertToPHPValue($value, self::makeSqlitePlatform());

        self::assertSame($value, $result);
    }

    #[DataProvider('provideConvertToPHPValues')]
    public function testConvertToPHPValueSucceeds(
        DateTimeInterface|string|null $value = null,
        ?DateTimeInterface $expectedValue = null,
    ): void {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $platform = self::makeSqlitePlatform();

        $phpValue = $type->convertToPHPValue($value, $platform);

        self::assertEquals($expectedValue, $phpValue);
    }

    public function testConvertToPHPValueThrowsConversionException(): void
    {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $platform = self::makeSqlitePlatform();
        $value = 'ineligible-value';
        $this->expectException(ConversionException::class);
        $this->expectExceptionMessage('Could not convert database value "ineligible-value" '
            . 'to Doctrine Type EonX\EasyDoctrine\Common\Type\CarbonImmutableDateTimeMicrosecondsType.');

        $type->convertToPHPValue($value, $platform);
    }

    #[DataProvider('provideDatabaseValues')]
    public function testConvertToPHPValueUsesUtcWhenDefaultTimezoneIsDifferent(string $value): void
    {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $defaultTimezone = \date_default_timezone_get();
        \date_default_timezone_set('Asia/Tokyo');

        try {
            $result = $type->convertToPHPValue($value, self::makeSqlitePlatform());
        } finally {
            \date_default_timezone_set($defaultTimezone);
        }

        self::assertSame('2022-01-01T10:00:00+00:00', $result?->toAtomString());
    }

    /**
     * @param class-string<\Doctrine\DBAL\Platforms\AbstractPlatform> $platformClass
     */
    #[DataProvider('provideFieldDeclarationValues')]
    public function testGetSqlDeclarationSucceeds(
        string $platformClass,
        array $fieldDeclaration,
        string $declaration,
    ): void {
        $type = new CarbonImmutableDateTimeMicrosecondsType();
        $platform = new $platformClass();

        $actualDeclaration = $type->getSqlDeclaration($fieldDeclaration, $platform);

        self::assertSame($declaration, $actualDeclaration);
    }
}
