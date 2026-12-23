<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Common\Type;

use Doctrine\DBAL\Types\ConversionException;
use EonX\EasyDoctrine\Common\Type\JsonbType;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(JsonbType::class)]
final class JsonbTypeTest extends AbstractUnitTestCase
{
    /**
     * @see testConvertToDatabaseValueSucceeds
     */
    public static function provideConvertToDatabaseValues(): iterable
    {
        foreach (self::provideConvertToPhpValues() as $name => $data) {
            if ($name === 'multidimensional array phpValue') {
                yield $name => [
                    'phpValue' => [
                        'key3' => '15',
                        'key1' => 'value1',
                        'key4' => 15,
                        'key2' => false,
                        'key6' => [
                            'sub-key-2' => 'bar',
                            'sub-key-3' => 42,
                            'sub-key-1' => 'foo',
                        ],
                        'key5' => [112, 242, 309, 310],
                    ],
                    'postgresValue' => '{"key3":"15","key1":"value1","key4":15,"key2":false,'
                        . '"key6":{"sub-key-2":"bar","sub-key-3":42,"sub-key-1":"foo"},"key5":[112,242,309,310]}',
                ];

                continue;
            }

            yield $name => $data;
        }

        yield 'object phpValue' => [
            'phpValue' => (object) [
                'property' => 'value',
            ],
            'postgresValue' => '{"property":"value"}',
        ];
    }

    /**
     * @see testConvertToPhpValueSucceeds
     */
    public static function provideConvertToPhpValues(): iterable
    {
        yield 'null phpValue' => [
            'phpValue' => null,
            'postgresValue' => null,
        ];
        yield 'empty phpValue' => [
            'phpValue' => [],
            'postgresValue' => '[]',
        ];
        yield 'integer phpValue' => [
            'phpValue' => 13,
            'postgresValue' => '13',
        ];
        yield 'float phpValue' => [
            'phpValue' => 13.93,
            'postgresValue' => '13.93',
        ];
        yield 'string phpValue' => [
            'phpValue' => 'a string value',
            'postgresValue' => '"a string value"',
        ];
        yield 'array of integers phpValue' => [
            'phpValue' => [681, 1185, 1878, 1989],
            'postgresValue' => '[681,1185,1878,1989]',
        ];
        yield 'multidimensional array phpValue' => [
            'phpValue' => [
                'key1' => 'value1',
                'key2' => false,
                'key3' => '15',
                'key4' => 15,
                'key5' => [112, 242, 309, 310],
                'key6' => [
                    'sub-key-1' => 'foo',
                    'sub-key-2' => 'bar',
                    'sub-key-3' => 42,
                ],
            ],
            'postgresValue' => '{"key3":"15","key1":"value1","key4":15,"key2":false,'
                . '"key6":{"sub-key-2":"bar","sub-key-3":42,"sub-key-1":"foo"},"key5":[112,242,309,310]}',
        ];
    }

    #[DataProvider('provideConvertToDatabaseValues')]
    public function testConvertToDatabaseValueSucceeds(mixed $phpValue, ?string $postgresValue = null): void
    {
        $type = new JsonbType();
        $platform = self::makeSqlitePlatform();

        $result = $type->convertToDatabaseValue($phpValue, $platform);

        self::assertSame($postgresValue, $result);
    }

    public function testConvertToDatabaseValueThrowsConversionException(): void
    {
        $type = new JsonbType();
        $value = \urldecode('some incorrectly encoded utf string %C4');

        $result = self::catchConversionException(
            static fn(): ?string => $type->convertToDatabaseValue($value, self::makeSqlitePlatform())
        );

        self::assertStringStartsWith(
            "Could not convert PHP value 'some incorrectly encoded utf string "
            . \urldecode('%C4') . "' to type EonX\EasyDoctrine\Common\Type\JsonbType.",
            $result->getMessage()
        );
        self::assertInstanceOf(JsonException::class, $result->getPrevious());
    }

    public function testConvertToPhpValueReadsResource(): void
    {
        $resource = \fopen('php://memory', 'r+');
        self::assertIsResource($resource);
        \fwrite($resource, '{"key2":2,"key1":1}');
        \rewind($resource);
        $type = new JsonbType();

        $result = $type->convertToPHPValue($resource, self::makeSqlitePlatform());

        \fclose($resource);
        self::assertSame(['key1' => 1, 'key2' => 2], $result);
    }

    public function testConvertToPhpValueReturnsNullForEmptyString(): void
    {
        $type = new JsonbType();

        $result = $type->convertToPHPValue('', self::makeSqlitePlatform());

        self::assertNull($result);
    }

    #[DataProvider('provideConvertToPhpValues')]
    public function testConvertToPhpValueSucceeds(mixed $phpValue, ?string $postgresValue = null): void
    {
        $type = new JsonbType();
        $platform = self::makeSqlitePlatform();

        $result = $type->convertToPHPValue($postgresValue, $platform);

        self::assertSame($phpValue, $result);
    }

    public function testConvertToPhpValueThrowsConversionException(): void
    {
        $type = new JsonbType();

        $result = self::catchConversionException(
            static fn(): mixed => $type->convertToPHPValue('ineligible-value', self::makeSqlitePlatform())
        );

        self::assertStringStartsWith(
            'Could not convert database value "ineligible-value" to Doctrine Type'
            . ' EonX\EasyDoctrine\Common\Type\JsonbType.',
            $result->getMessage()
        );
        self::assertInstanceOf(JsonException::class, $result->getPrevious());
    }

    public function testGetNameSucceeds(): void
    {
        $type = new JsonbType();

        $result = $type->getName();

        self::assertSame('jsonb', $result);
    }

    public function testGetSQLDeclaration(): void
    {
        $type = new JsonbType();
        $platform = self::makeSqlitePlatform();

        $result = $type->getSQLDeclaration([], $platform);

        self::assertSame('JSONB', $result);
    }

    private static function catchConversionException(callable $callback): ConversionException
    {
        try {
            $callback();
        } catch (ConversionException $exception) {
            return $exception;
        }

        self::fail('ConversionException was not thrown.');
    }
}
