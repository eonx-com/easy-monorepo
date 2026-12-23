<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Helper;

use EonX\EasyUtils\Common\Helper\ArrayHelper;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ArrayHelperTest extends AbstractUnitTestCase
{
    /**
     * @see testFlattenSucceeds
     */
    public static function provideFlattenData(): iterable
    {
        yield 'Empty array' => [
            'array' => [],
            'expectedResult' => [],
        ];

        yield 'Nested arrays' => [
            'array' => [
                'address' => [
                    'geo' => [
                        'lat' => 1.5,
                    ],
                    'lines' => ['first', 'second'],
                ],
                'name' => 'Nathan',
            ],
            'expectedResult' => [
                'address/geo/lat' => 1.5,
                'address/lines/0' => 'first',
                'address/lines/1' => 'second',
                'name' => 'Nathan',
            ],
        ];

        yield 'Empty nested array and null are kept as values' => [
            'array' => [
                'name' => null,
                'tags' => [],
            ],
            'expectedResult' => [
                'name' => null,
                'tags' => [],
            ],
        ];
    }

    /**
     * @see testSetSucceeds
     */
    public static function provideSetData(): iterable
    {
        yield 'New nested key' => [
            'array' => [
                'name' => 'Nathan',
            ],
            'key' => 'address/city',
            'expectedResult' => [
                'name' => 'Nathan',
                'address' => [
                    'city' => 'some-value',
                ],
            ],
        ];

        yield 'Existing nested key' => [
            'array' => [
                'address' => [
                    'city' => 'Melbourne',
                    'state' => 'VIC',
                ],
            ],
            'key' => 'address/city',
            'expectedResult' => [
                'address' => [
                    'city' => 'some-value',
                    'state' => 'VIC',
                ],
            ],
        ];

        yield 'Scalar on the path is replaced with array' => [
            'array' => [
                'address' => 'Melbourne',
            ],
            'key' => 'address/city',
            'expectedResult' => [
                'address' => [
                    'city' => 'some-value',
                ],
            ],
        ];

        yield 'Empty key parts are skipped' => [
            'array' => [],
            'key' => '/address//city',
            'expectedResult' => [
                'address' => [
                    'city' => 'some-value',
                ],
            ],
        ];

        yield 'Integer key' => [
            'array' => ['first', 'second'],
            'key' => 1,
            'expectedResult' => ['first', 'some-value'],
        ];
    }

    /**
     * @see testSmartReplaceSucceeds
     */
    public static function provideSmartReplaceData(): iterable
    {
        yield 'Without replacements' => [
            'array' => [
                'address' => [
                    'city' => 'Melbourne',
                ],
            ],
            'replacements' => [],
            'expectedResult' => [
                'address' => [
                    'city' => 'Melbourne',
                ],
            ],
        ];

        yield 'Nested value is replaced and other values are kept' => [
            'array' => [
                'address' => [
                    'city' => 'Melbourne',
                    'state' => 'VIC',
                ],
            ],
            'replacements' => [
                [
                    'address' => [
                        'city' => 'Geelong',
                    ],
                ],
            ],
            'expectedResult' => [
                'address' => [
                    'city' => 'Geelong',
                    'state' => 'VIC',
                ],
            ],
        ];

        yield 'Last replacement wins' => [
            'array' => [
                'name' => 'first',
            ],
            'replacements' => [
                [
                    'name' => 'second',
                ],
                [
                    'name' => 'third',
                ],
            ],
            'expectedResult' => [
                'name' => 'third',
            ],
        ];
    }

    #[DataProvider('provideFlattenData')]
    public function testFlattenSucceeds(array $array, array $expectedResult): void
    {
        $result = ArrayHelper::flatten($array);

        self::assertSame($expectedResult, $result);
    }

    public function testFlattenSucceedsWithPrepend(): void
    {
        $result = ArrayHelper::flatten([
            'city' => 'Melbourne',
        ], 'address/');

        self::assertSame([
            'address/city' => 'Melbourne',
        ], $result);
    }

    #[DataProvider('provideSetData')]
    public function testSetSucceeds(array $array, int|string $key, array $expectedResult): void
    {
        ArrayHelper::set($array, $key, 'some-value');

        self::assertSame($expectedResult, $array);
    }

    /**
     * @param array[] $replacements
     */
    #[DataProvider('provideSmartReplaceData')]
    public function testSmartReplaceSucceeds(array $array, array $replacements, array $expectedResult): void
    {
        $result = ArrayHelper::smartReplace($array, ...$replacements);

        self::assertSame($expectedResult, $result);
    }

    public function testUnflattenSucceeds(): void
    {
        $result = ArrayHelper::unflatten([
            'address/geo/lat' => 1.5,
            'address/lines/0' => 'first',
            'address/lines/1' => 'second',
            'name' => 'Nathan',
        ]);

        self::assertSame(
            [
                'address' => [
                    'geo' => [
                        'lat' => 1.5,
                    ],
                    'lines' => ['first', 'second'],
                ],
                'name' => 'Nathan',
            ],
            $result
        );
    }
}
