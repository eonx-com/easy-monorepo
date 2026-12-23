<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyTest\Common\Trait\ArrayAssertionTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

final class ArrayAssertionTraitTest extends TestCase
{
    use ArrayAssertionTrait;

    /**
     * @see testAssertArrayStructureFails
     */
    public static function provideInvalidData(): iterable
    {
        yield 'missing key' => [
            'structure' => ['id', 'name'],
            'array' => ['id' => 1],
            'expectedMessage' => "Failed asserting that an array has the key 'name'.",
        ];

        yield 'unexpected key' => [
            'structure' => ['id'],
            'array' => ['id' => 1, 'name' => 'some-name'],
            'expectedMessage' => 'Failed asserting that two arrays are identical.',
        ];

        yield 'array instead of a scalar' => [
            'structure' => ['id'],
            'array' => ['id' => [1]],
            'expectedMessage' => 'is not of type array',
        ];

        yield 'scalar instead of an array' => [
            'structure' => ['tags' => []],
            'array' => ['tags' => 'some-tag'],
            'expectedMessage' => "Failed asserting that 'some-tag' is of type array.",
        ];

        yield 'missing key with a nested structure' => [
            'structure' => ['author' => ['id']],
            'array' => [],
            'expectedMessage' => "Failed asserting that an array has the key 'author'.",
        ];

        yield 'missing key in a nested structure' => [
            'structure' => ['author' => ['id']],
            'array' => ['author' => []],
            'expectedMessage' => "Failed asserting that an array has the key 'id'.",
        ];

        yield 'unexpected key in a nested structure' => [
            'structure' => ['author' => ['id']],
            'array' => ['author' => ['id' => 1, 'name' => 'some-name']],
            'expectedMessage' => 'Failed asserting that two arrays are identical.',
        ];

        yield 'missing key in the last item of a list' => [
            'structure' => ['*' => ['id']],
            'array' => [['id' => 1], ['name' => 'some-name']],
            'expectedMessage' => "Failed asserting that an array has the key 'id'.",
        ];
    }

    /**
     * @see testAssertArrayStructureSucceeds
     */
    public static function provideValidData(): iterable
    {
        yield 'empty array' => [
            'structure' => [],
            'array' => [],
        ];

        yield 'scalars in another order' => [
            'structure' => ['id', 'name'],
            'array' => ['name' => 'some-name', 'id' => 1],
        ];

        yield 'null' => [
            'structure' => ['name'],
            'array' => ['name' => null],
        ];

        yield 'array with any content' => [
            'structure' => ['id', 'tags' => []],
            'array' => ['id' => 1, 'tags' => ['some-tag', 'another-tag']],
        ];

        yield 'nested structure' => [
            'structure' => ['id', 'author' => ['id', 'address' => ['city']]],
            'array' => ['id' => 1, 'author' => ['id' => 2, 'address' => ['city' => 'some-city']]],
        ];

        yield 'list' => [
            'structure' => ['items' => ['*' => ['id']]],
            'array' => ['items' => [['id' => 1], ['id' => 2]]],
        ];

        yield 'empty list' => [
            'structure' => ['items' => ['*' => ['id']]],
            'array' => ['items' => []],
        ];
    }

    #[DataProvider('provideInvalidData')]
    public function testAssertArrayStructureFails(array $structure, array $array, string $expectedMessage): void
    {
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessage($expectedMessage);

        self::assertArrayStructure($structure, $array);
    }

    #[DataProvider('provideValidData')]
    public function testAssertArrayStructureSucceeds(array $structure, array $array): void
    {
        self::assertArrayStructure($structure, $array);
    }
}
