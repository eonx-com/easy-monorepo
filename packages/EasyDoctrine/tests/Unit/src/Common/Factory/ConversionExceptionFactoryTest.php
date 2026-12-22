<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Common\Factory;

use Doctrine\DBAL\Types\ConversionException;
use EonX\EasyDoctrine\Common\Factory\ConversionExceptionFactory;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use RuntimeException;
use stdClass;

final class ConversionExceptionFactoryTest extends AbstractUnitTestCase
{
    /**
     * @see testInvalidFormatSucceedsWithDbal3
     */
    public static function provideInvalidFormatData(): iterable
    {
        yield 'String' => [
            'value' => 'some-value',
            'expectedValue' => 'some-value',
        ];

        yield 'String of maximum length' => [
            'value' => 'some-value-with-32-characters-ok',
            'expectedValue' => 'some-value-with-32-characters-ok',
        ];

        yield 'Too long string' => [
            'value' => 'some-value-with-33-characters-cut',
            'expectedValue' => 'some-value-with-33-c...',
        ];

        yield 'Integer' => [
            'value' => 123,
            'expectedValue' => '123',
        ];

        yield 'Float' => [
            'value' => 1.5,
            'expectedValue' => '1.5',
        ];

        yield 'True' => [
            'value' => true,
            'expectedValue' => '1',
        ];

        yield 'False' => [
            'value' => false,
            'expectedValue' => '0',
        ];

        yield 'Null' => [
            'value' => null,
            'expectedValue' => '',
        ];

        yield 'Object' => [
            'value' => new stdClass(),
            'expectedValue' => 'stdClass',
        ];
    }

    /**
     * @see testInvalidTypeSucceedsWithDbal3
     */
    public static function provideInvalidTypeData(): iterable
    {
        yield 'String' => [
            'value' => 'some-value',
            'expectedValue' => "'some-value'",
        ];

        yield 'Null' => [
            'value' => null,
            'expectedValue' => 'NULL',
        ];

        yield 'Object' => [
            'value' => new stdClass(),
            'expectedValue' => 'of type stdClass',
        ];
    }

    #[DataProvider('provideInvalidFormatData')]
    #[RunInSeparateProcess]
    public function testInvalidFormatSucceedsWithDbal3(mixed $value, string $expectedValue): void
    {
        self::hideDbal4Exceptions();
        $previous = new RuntimeException('some-message');

        $result = ConversionExceptionFactory::invalidFormat($value, 'some-type', 'some-format', $previous);

        self::assertSame(ConversionException::class, $result::class);
        self::assertSame(
            \sprintf(
                'Could not convert database value "%s" to Doctrine Type some-type. Expected format: some-format',
                $expectedValue
            ),
            $result->getMessage()
        );
        self::assertSame($previous, $result->getPrevious());
    }

    public function testInvalidFormatSucceedsWithInstalledDbal(): void
    {
        $previous = new RuntimeException('some-message');

        $result = ConversionExceptionFactory::invalidFormat('some-value', 'some-type', 'some-format', $previous);

        self::assertStringStartsWith(
            'Could not convert database value "some-value" to Doctrine Type some-type. Expected format',
            $result->getMessage()
        );
        self::assertSame($previous, $result->getPrevious());
    }

    #[DataProvider('provideInvalidTypeData')]
    #[RunInSeparateProcess]
    public function testInvalidTypeSucceedsWithDbal3(mixed $value, string $expectedValue): void
    {
        self::hideDbal4Exceptions();
        $previous = new RuntimeException('some-message');

        $result = ConversionExceptionFactory::invalidType(
            $value,
            'some-type',
            ['some-possible-type', 'some-other-possible-type'],
            $previous
        );

        self::assertSame(ConversionException::class, $result::class);
        self::assertSame(
            \sprintf(
                'Could not convert PHP value %s to type some-type.'
                . ' Expected one of the following types: some-possible-type, some-other-possible-type',
                $expectedValue
            ),
            $result->getMessage()
        );
        self::assertSame($previous, $result->getPrevious());
    }

    public function testInvalidTypeSucceedsWithInstalledDbal(): void
    {
        $previous = new RuntimeException('some-message');

        $result = ConversionExceptionFactory::invalidType('some-value', 'some-type', ['some-possible-type'], $previous);

        self::assertStringStartsWith(
            "Could not convert PHP value 'some-value' to type some-type."
            . ' Expected one of the following types: some-possible-type',
            $result->getMessage()
        );
        self::assertSame($previous, $result->getPrevious());
    }

    private static function hideDbal4Exceptions(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\str_starts_with($class, 'Doctrine\DBAL\Types\Exception\\') === false) {
                    $autoloader($class);
                }
            });
        }
    }
}
