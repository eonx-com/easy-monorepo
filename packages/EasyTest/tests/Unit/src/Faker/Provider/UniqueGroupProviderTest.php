<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Faker\Provider;

use EonX\EasyTest\Faker\Generator\UniqueGroupPropertyValueGenerator;
use EonX\EasyTest\Faker\Provider\UniqueGroupProvider;
use Faker\Factory;
use LogicException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class UniqueGroupProviderTest extends TestCase
{
    public function testClearUniqueGroupsAllowsTheSameValuesAgain(): void
    {
        $sut = new UniqueGroupProvider(Factory::create());
        $attributes = [
            'code' => self::createAttribute($sut, 'some-group', ['some-code']),
        ];
        $sut->processUniqueGroups($attributes, stdClass::class);

        $sut->clearUniqueGroups();

        self::assertSame(['code' => 'some-code'], $sut->processUniqueGroups($attributes, stdClass::class));
    }

    public function testProcessUniqueGroupsFailsWhenAllCombinationsAreUsed(): void
    {
        $sut = new UniqueGroupProvider(Factory::create());
        $attributes = [
            'code' => self::createAttribute($sut, 'some-group', ['some-code']),
            'status' => self::createAttribute($sut, 'some-group', ['some-status']),
        ];
        $sut->processUniqueGroups($attributes, stdClass::class);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Can not generate unique parameters [code, status] group due 3000 iterations');

        $sut->processUniqueGroups($attributes, stdClass::class);
    }

    public function testProcessUniqueGroupsKeepsFactoriesAndGroupsApart(): void
    {
        $sut = new UniqueGroupProvider(Factory::create());
        $attributes = [
            'first' => self::createAttribute($sut, 'some-group', ['some-value']),
            'second' => self::createAttribute($sut, 'another-group', ['some-value']),
        ];

        $firstResult = $sut->processUniqueGroups($attributes, 'some-factory');
        $secondResult = $sut->processUniqueGroups($attributes, 'another-factory');

        self::assertSame(
            [
                'first' => 'some-value',
                'second' => 'some-value',
            ],
            $firstResult
        );
        self::assertSame($firstResult, $secondResult);
    }

    public function testProcessUniqueGroupsReturnsAllCombinations(): void
    {
        $sut = new UniqueGroupProvider(Factory::create());
        $attributes = [
            'code' => self::createAttribute($sut, 'some-group', ['a', 'b']),
            'name' => 'some-name',
            'status' => self::createAttribute($sut, 'some-group', ['active', 'inactive']),
        ];
        $results = [];

        for ($i = 0; $i < 4; $i++) {
            $results[] = $sut->processUniqueGroups($attributes, stdClass::class);
        }

        self::assertEqualsCanonicalizing(
            [
                [
                    'code' => 'a',
                    'name' => 'some-name',
                    'status' => 'active',
                ],
                [
                    'code' => 'a',
                    'name' => 'some-name',
                    'status' => 'inactive',
                ],
                [
                    'code' => 'b',
                    'name' => 'some-name',
                    'status' => 'active',
                ],
                [
                    'code' => 'b',
                    'name' => 'some-name',
                    'status' => 'inactive',
                ],
            ],
            $results
        );
    }

    public function testProcessUniqueGroupsReturnsAttributesWithoutGroups(): void
    {
        $sut = new UniqueGroupProvider(Factory::create());

        $result = $sut->processUniqueGroups(['name' => 'some-name'], stdClass::class);

        self::assertSame(['name' => 'some-name'], $result);
    }

    public function testUniqueGroupReturnsOneGeneratorForEachGroup(): void
    {
        $sut = new UniqueGroupProvider(Factory::create());

        $generator = $sut->uniqueGroup('some-group');

        self::assertSame($generator, $sut->uniqueGroup('some-group'));
        self::assertNotSame($generator, $sut->uniqueGroup('another-group'));
    }

    private static function createAttribute(
        UniqueGroupProvider $provider,
        string $groupName,
        array $values,
        string $method = 'randomElement',
    ): UniqueGroupPropertyValueGenerator {
        return $provider->uniqueGroup($groupName)
            ->{$method}($values);
    }
}
