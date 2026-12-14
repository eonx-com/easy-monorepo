<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Trimmer;

use EonX\EasyUtils\Common\Trimmer\RecursiveStringTrimmer;
use EonX\EasyUtils\Tests\Stub\ValueObject\StringableStub;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use stdClass;

final class RecursiveStringTrimmerTest extends AbstractUnitTestCase
{
    /**
     * @see testCleanSucceeds
     */
    public static function provideDataForClean(): iterable
    {
        $object1 = new stdClass();
        $object2 = new StringableStub();
        yield 'data is a string' => [
            'data' => " \t\n\r\0\x0B" . '123' . \PHP_EOL,
            'exceptKeys' => [],
            'expectedResult' => '123',
        ];
        yield 'data is a string with ASCII and Unicode whitespace' => [
            'data' => " \u{00A0}\t\f\u{2003}123\u{0085}\n\u{3000} ",
            'exceptKeys' => [],
            'expectedResult' => '123',
        ];
        yield 'data is a string of Unicode whitespace only' => [
            'data' => "\u{00A0}\u{2003}\u{3000}",
            'exceptKeys' => [],
            'expectedResult' => '',
        ];
        yield 'data is a string with Unicode whitespace inside' => [
            'data' => "\u{2003}1\u{00A0}2\u{2003}",
            'exceptKeys' => [],
            'expectedResult' => "1\u{00A0}2",
        ];
        yield 'data is a string with multibyte characters next to Unicode whitespace' => [
            'data' => "\u{00A0}\u{20AC}1\u{00E0}\u{00A0}",
            'exceptKeys' => [],
            'expectedResult' => "\u{20AC}1\u{00E0}",
        ];
        yield 'data is a string with invalid UTF-8 (only ASCII whitespace is trimmed)' => [
            'data' => " \u{00A0}abc\xFF ",
            'exceptKeys' => [],
            'expectedResult' => "\u{00A0}abc\xFF",
        ];
        yield 'data is an integer' => [
            'data' => 123,
            'exceptKeys' => [],
            'expectedResult' => 123,
        ];
        yield 'data is a bool' => [
            'data' => true,
            'exceptKeys' => [],
            'expectedResult' => true,
        ];
        yield 'data is an object' => [
            'data' => $object1,
            'exceptKeys' => [],
            'expectedResult' => $object1,
        ];
        yield 'data is an object with `__toString`' => [
            'data' => $object2,
            'exceptKeys' => [],
            'expectedResult' => $object2,
        ];
        yield 'data is an array of objects' => [
            'data' => [$object1, $object2],
            'exceptKeys' => [],
            'expectedResult' => [$object1, $object2],
        ];
        yield 'data is a float' => [
            'data' => 1.23,
            'exceptKeys' => [],
            'expectedResult' => 1.23,
        ];
        yield 'data is an array' => [
            'data' => ['  123  ', '  abc  ', 123],
            'exceptKeys' => [],
            'expectedResult' => ['123', 'abc', 123],
        ];
        yield 'data is an assoc array' => [
            'data' => [
                'key1' => '  123  ',
                'key2' => '  abc  ',
            ],
            'exceptKeys' => [],
            'expectedResult' => [
                'key1' => '123',
                'key2' => 'abc',
            ],
        ];
        yield 'data is an assoc array (exceptKeys key1)' => [
            'data' => [
                'key1' => '  123  ',
                'key2' => '  abc  ',
            ],
            'exceptKeys' => ['key1'],
            'expectedResult' => [
                'key1' => '  123  ',
                'key2' => 'abc',
            ],
        ];
        yield 'data is an assoc array with Unicode whitespace (exceptKeys key1)' => [
            'data' => [
                'key1' => "\u{00A0}123\u{00A0}",
                'key2' => "\u{00A0}abc\u{00A0}",
            ],
            'exceptKeys' => ['key1'],
            'expectedResult' => [
                'key1' => "\u{00A0}123\u{00A0}",
                'key2' => 'abc',
            ],
        ];
        yield 'data is a multidimensional assoc array' => [
            'data' => [
                'key1' => '  123  ',
                'key2' => '  aBc  ',
                'key3' => [
                    'key3.1' => '  456  ',
                    'key3.2' => '  dEf  ',
                    'key3.3' => [
                        'key3.3.1' => '  789  ',
                        'key3.3.2' => '  gHi  ',
                    ],
                ],
            ],
            'exceptKeys' => [],
            'expectedResult' => [
                'key1' => '123',
                'key2' => 'aBc',
                'key3' => [
                    'key3.1' => '456',
                    'key3.2' => 'dEf',
                    'key3.3' => [
                        'key3.3.1' => '789',
                        'key3.3.2' => 'gHi',
                    ],
                ],
            ],
        ];
        yield 'data is a multidimensional assoc array (exceptKeys key3.key3.3.key3.3.2)' => [
            'data' => [
                'key1' => '  123  ',
                'key2' => '  aBc  ',
                'key3' => [
                    'key3.1' => '  456  ',
                    'key3.2' => '  dEf  ',
                    'key3.3' => [
                        'key3.3.1' => '  789  ',
                        'key3.3.2' => '  gHi  ',
                    ],
                ],
            ],
            'exceptKeys' => ['key3.key3.3.key3.3.2'],
            'expectedResult' => [
                'key1' => '123',
                'key2' => 'aBc',
                'key3' => [
                    'key3.1' => '456',
                    'key3.2' => 'dEf',
                    'key3.3' => [
                        'key3.3.1' => '789',
                        'key3.3.2' => '  gHi  ',
                    ],
                ],
            ],
        ];
        yield 'data is a mixed array' => [
            'data' => [
                'key1' => '  123  ',
                'key2' => '  abc  ',
                '  456  ',
                '  def  ',
            ],
            'exceptKeys' => [],
            'expectedResult' => [
                'key1' => '123',
                'key2' => 'abc',
                '456',
                'def',
            ],
        ];
    }

    /**
     * @param string[] $exceptKeys
     */
    #[DataProvider('provideDataForClean')]
    public function testCleanSucceeds(mixed $data, array $exceptKeys, mixed $expectedResult): void
    {
        $cleaner = new RecursiveStringTrimmer();

        $result = $cleaner->trim($data, $exceptKeys);

        self::assertSame($expectedResult, $result);
    }
}
