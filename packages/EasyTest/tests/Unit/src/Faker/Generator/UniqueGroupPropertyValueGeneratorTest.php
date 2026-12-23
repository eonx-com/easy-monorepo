<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Faker\Generator;

use EonX\EasyTest\Faker\Generator\UniqueGroupPropertyValueGenerator;
use Faker\Factory;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Uid\Uuid;
use UnexpectedValueException;

final class UniqueGroupPropertyValueGeneratorTest extends TestCase
{
    /**
     * @see testGenerateValueReturnsAString
     */
    public static function provideValues(): iterable
    {
        yield 'string' => [
            'value' => 'some-value',
            'expectedResult' => 'some-value',
        ];

        yield 'integer' => [
            'value' => 42,
            'expectedResult' => '42',
        ];

        yield 'null' => [
            'value' => null,
            'expectedResult' => '',
        ];

        yield 'stringable' => [
            'value' => Uuid::fromString('0193f5a0-0000-7000-8000-000000000001'),
            'expectedResult' => '0193f5a0-0000-7000-8000-000000000001',
        ];
    }

    public function testGenerateValueCallsTheMethodsInTheGivenOrder(): void
    {
        $sut = new UniqueGroupPropertyValueGenerator(
            Factory::create(),
            ['2035-01-02 03:04:05 UTC', '2035-01-02 03:04:05 UTC', 'UTC'],
            'dateTimeBetween',
            'some-group'
        );

        $sut->__call('modify', ['+1 day']);
        $sut->__call('format', ['Y-m-d H:i']);

        $result = $sut->generateValue();

        self::assertSame('2035-01-03 03:04', $result);
    }

    public function testGenerateValueFailsWhenTheValueIsNotStringable(): void
    {
        $sut = new UniqueGroupPropertyValueGenerator(
            Factory::create(),
            [[new stdClass()]],
            'randomElement',
            'some-group'
        );

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage(
            'The value generated for unique group "some-group" is not a string or stringable. Got: stdClass'
        );

        $sut->generateValue();
    }

    #[DataProvider('provideValues')]
    public function testGenerateValueReturnsAString(mixed $value, string $expectedResult): void
    {
        $sut = new UniqueGroupPropertyValueGenerator(Factory::create(), [[$value]], 'randomElement', 'some-group');

        $result = $sut->generateValue();

        self::assertSame($expectedResult, $result);
    }

    public function testGenerateValueReturnsNoValueForAnUnknownFormatter(): void
    {
        $sut = new UniqueGroupPropertyValueGenerator(Factory::create(), [], 'SomeClass::someMethod', 'some-group');

        try {
            $result = $sut->generateValue();
        } catch (InvalidArgumentException) {
        }

        self::assertSame('', $result ?? '');
    }
}
