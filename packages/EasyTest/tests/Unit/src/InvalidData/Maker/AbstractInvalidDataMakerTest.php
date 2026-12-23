<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\InvalidData\Maker;

use Closure;
use EonX\EasyTest\InvalidData\Maker\AbstractInvalidDataMaker;
use EonX\EasyTest\Tests\Fixture\Maker\SomeInvalidDataMaker;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class AbstractInvalidDataMakerTest extends TestCase
{
    /**
     * @see testItCreatesInvalidData
     */
    public static function provideOptions(): iterable
    {
        yield 'defaults' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->yieldValue(42),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => 42,
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'as string' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->asString()
                ->yieldValue(42),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => '42',
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'as array element' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->asArrayElement()
                ->yieldValue(42),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => [42],
                    ],
                    'propertyPath' => 'someProperty[0]',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'custom message' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->message('another-message')
                ->yieldValue(42),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => 42,
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'another-message',
                ],
            ],
        ];

        yield 'custom property path' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->propertyPath('anotherProperty')
                ->yieldValue(42),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => 42,
                    ],
                    'propertyPath' => 'anotherProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'wrapped' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->wrapWith('wrapper')
                ->yieldValue(42),
            'expectedResult' => [
                'wrapper.someProperty is invalid' => [
                    'data' => [
                        'wrapper' => [
                            'someProperty' => 42,
                        ],
                    ],
                    'propertyPath' => 'wrapper.someProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'wrapped array element' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->wrapWith('wrapper')
                ->asArrayElement()
                ->yieldValue(42),
            'expectedResult' => [
                'wrapper.someProperty[0] is invalid' => [
                    'data' => [
                        'wrapper' => [
                            'someProperty' => [42],
                        ],
                    ],
                    'propertyPath' => 'wrapper.someProperty[0]',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'related property' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker
                ->yieldValueWithRelatedProperty('relatedProperty', 'related-value'),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => 'some-value',
                        'relatedProperty' => 'related-value',
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'collection of empty stubs' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker->yieldValue([[], []]),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => [[], []],
                    ],
                    'propertyPath' => 'someProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];

        yield 'nested array' => [
            'arrange' => static fn(SomeInvalidDataMaker $maker): iterable => $maker
                ->yieldValue(['nestedProperty' => ['deepProperty' => 42]]),
            'expectedResult' => [
                'someProperty is invalid' => [
                    'data' => [
                        'someProperty' => [
                            'nestedProperty' => [
                                'deepProperty' => 42,
                            ],
                        ],
                    ],
                    'propertyPath' => 'someProperty.nestedProperty.deepProperty',
                    'validationErrorMessage' => 'some-message',
                ],
            ],
        ];
    }

    #[RunInSeparateProcess]
    public function testAddTranslationsAddsAYamlFile(): void
    {
        AbstractInvalidDataMaker::addTranslations(__DIR__ . '/../../../../Fixture/translations/messages.en.yaml');
        $sut = SomeInvalidDataMaker::make('someProperty');

        $result = [
            ...\array_values([...$sut->yieldTranslatedMessage('some_key', ['{{ name }}' => 'some-name'])]),
            ...\array_values([...$sut->yieldTranslatedMessage('some_plural_key', plural: 1)]),
            ...\array_values([...$sut->yieldTranslatedMessage('some_plural_key', plural: 3)]),
            ...\array_values([...$sut->yieldBlankString()]),
        ];

        self::assertSame(
            ['Some message for some-name', 'One item', '3 items', 'This value should not be blank.'],
            \array_column($result, 'validationErrorMessage')
        );
    }

    #[RunInSeparateProcess]
    public function testAddTranslationsWithAnUnsupportedFormatFails(): void
    {
        AbstractInvalidDataMaker::addTranslations('messages.en.json');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Only YAML and XLF translation formats are supported.');

        SomeInvalidDataMaker::make('someProperty');
    }

    public function testAsStringFailsWhenTheValueIsNotScalar(): void
    {
        $sut = SomeInvalidDataMaker::make('someProperty')
            ->asString();

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Value must be scalar when using asString().');

        \iterator_to_array($sut->yieldValue([]));
    }

    /**
     * @param \Closure(\EonX\EasyTest\Tests\Fixture\Maker\SomeInvalidDataMaker): iterable $arrange
     */
    #[DataProvider('provideOptions')]
    public function testItCreatesInvalidData(Closure $arrange, array $expectedResult): void
    {
        $sut = SomeInvalidDataMaker::make('someProperty');

        $result = \iterator_to_array($arrange($sut));

        self::assertSame($expectedResult, $result);
    }
}
