<?php
declare(strict_types=1);

namespace EonX\EasyRandom\Tests\Unit\Generator;

use EonX\EasyRandom\Constraint\CallbackRandomStringConstraint;
use EonX\EasyRandom\Enum\Alphabet;
use EonX\EasyRandom\Exception\InvalidRandomStringException;
use EonX\EasyRandom\Generator\RandomStringGenerator;
use EonX\EasyRandom\Tests\Stub\Constraint\AlwaysValidRandomStringConstraintStub;
use EonX\EasyRandom\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyRandom\ValueObject\RandomStringConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\String\UnicodeString;

final class RandomStringGeneratorTest extends AbstractUnitTestCase
{
    /**
     * @see testInvalidRandomStringExceptionThrown
     */
    public static function provideInvalidConstraints(): iterable
    {
        $alwaysInvalid = new CallbackRandomStringConstraint(static fn(): bool => false);

        yield 'Only constraint is invalid' => [
            'constraints' => [$alwaysInvalid],
        ];

        yield 'First constraint is invalid' => [
            'constraints' => [$alwaysInvalid, new AlwaysValidRandomStringConstraintStub()],
        ];

        yield 'Last constraint is invalid' => [
            'constraints' => [new AlwaysValidRandomStringConstraintStub(), $alwaysInvalid],
        ];
    }

    /**
     * @see testRandomString
     */
    public static function provideRandomStringData(): iterable
    {
        yield 'Default configs' => [
            'randomStringConfig' => new RandomStringConfig(100),
            'assert' => static function (string $randomString): void {
                // No body needed
            },
        ];

        foreach (Alphabet::cases() as $alphabet) {
            $alphabetMethod = \sprintf('exclude%s', $alphabet->name);
            yield \sprintf('Exclude %s', $alphabet->name) => [
                'randomStringConfig' => new RandomStringConfig(100)
                    ->$alphabetMethod(),
                'assert' => static function (string $randomString) use ($alphabet): void {
                    self::assertAlphabetExcluded($alphabet, $randomString);
                },
            ];

            $alphabetMethod = \sprintf('include%s', $alphabet->name);
            yield \sprintf('Include only %s', $alphabet->name) => [
                'randomStringConfig' => new RandomStringConfig(100)
                    ->clear()
                    ->$alphabetMethod(),
                'assert' => static function (string $randomString) use ($alphabet): void {
                    self::assertIncludesOnly($alphabet, $randomString);
                },
            ];
        }

        yield 'Override alphabet' => [
            'randomStringConfig' => new RandomStringConfig(100)
                ->alphabet('EONX'),
            'assert' => static function (string $randomString): void {
                self::assertIncludesOnly('EONX', $randomString);
            },
        ];

        yield 'User friendly' => [
            'randomStringConfig' => new RandomStringConfig(100)
                ->constraints([new AlwaysValidRandomStringConstraintStub()])
                ->maxAttempts(10)
                ->userFriendly(),
            'assert' => static function (string $randomString): void {
                self::assertAlphabetExcluded(Alphabet::Ambiguous, $randomString);
                self::assertAlphabetExcluded(Alphabet::Lowercase, $randomString);
                self::assertAlphabetExcluded(Alphabet::Symbol, $randomString);
                self::assertAlphabetExcluded(Alphabet::Similar, $randomString);
                self::assertAlphabetExcluded(Alphabet::Vowel, $randomString);
            },
        ];

        yield 'Prefix respect length' => [
            'randomStringConfig' => new RandomStringConfig(16)
                ->prefix('eonx_')
                ->userFriendly(),
            'assert' => static function (string $randomString): void {
                self::assertSame(16, new UnicodeString($randomString)->length());
            },
        ];

        yield 'Suffix respect length' => [
            'randomStringConfig' => new RandomStringConfig(16)
                ->suffix('_eonx')
                ->userFriendly(),
            'assert' => static function (string $randomString): void {
                self::assertSame(16, new UnicodeString($randomString)->length());
            },
        ];

        yield 'Prefix and Suffix respect length' => [
            'randomStringConfig' => new RandomStringConfig(16)
                ->prefix('eonx_')
                ->suffix('_eonx')
                ->userFriendly(),
            'assert' => static function (string $randomString): void {
                self::assertSame(16, new UnicodeString($randomString)->length());
            },
        ];
    }

    public function testGenerateKeepsNoStateBetweenCalls(): void
    {
        $sut = new RandomStringGenerator();

        // An alphabet needs two characters, a repeated one makes the result predictable
        $result1 = $sut->generate(new RandomStringConfig(4)->alphabet('AA')->prefix('x'));
        $result2 = $sut->generate(new RandomStringConfig(6)->alphabet('BB')->maxAttempts(2));

        self::assertSame('xAAA', $result1);
        self::assertSame('BBBBBB', $result2);
    }

    public function testGenerateRetriesUntilRandomStringIsValid(): void
    {
        $checkedStrings = [];
        $validOnThirdAttempt = new CallbackRandomStringConstraint(
            static function (string $randomString) use (&$checkedStrings): bool {
                $checkedStrings[] = $randomString;

                return \count($checkedStrings) === 3;
            }
        );
        $randomStringConfig = new RandomStringConfig(100)
            ->constraints([$validOnThirdAttempt])
            ->maxAttempts(10);
        $sut = new RandomStringGenerator();

        $result = $sut->generate($randomStringConfig);

        self::assertCount(3, $checkedStrings);
        self::assertCount(3, \array_unique($checkedStrings));
        self::assertSame($checkedStrings[2], $result);
    }

    public function testGenerateStopsAfterMaxAttempts(): void
    {
        $attempts = 0;
        $alwaysInvalid = new CallbackRandomStringConstraint(static function () use (&$attempts): bool {
            $attempts++;

            return false;
        });
        $randomStringConfig = new RandomStringConfig(8)
            ->constraints([$alwaysInvalid])
            ->maxAttempts(5);
        $sut = new RandomStringGenerator();

        try {
            $sut->generate($randomStringConfig);
            self::fail('InvalidRandomStringException was not thrown');
        } catch (InvalidRandomStringException) {
            self::assertSame(5, $attempts);
        }
    }

    public function testGenerateSucceedsWithPrefixAndSuffixAroundOneRandomCharacter(): void
    {
        // An alphabet needs two characters, a repeated one makes the result predictable
        $randomStringConfig = new RandomStringConfig(9)
            ->alphabet('XX')
            ->prefix('eonx_')
            ->suffix('_id');
        $sut = new RandomStringGenerator();

        $result = $sut->generate($randomStringConfig);

        self::assertSame('eonx_X_id', $result);
    }

    /**
     * @param \EonX\EasyRandom\Constraint\RandomStringConstraintInterface[] $constraints
     */
    #[DataProvider('provideInvalidConstraints')]
    public function testInvalidRandomStringExceptionThrown(array $constraints): void
    {
        $this->expectException(InvalidRandomStringException::class);
        $this->expectExceptionMessage('Could not generate valid random string for alphabet "EONX"');
        $randomStringConfig = new RandomStringConfig(8)
            ->alphabet('EONX')
            ->constraints($constraints);

        new RandomStringGenerator()
            ->generate($randomStringConfig);
    }

    #[DataProvider('provideRandomStringData')]
    public function testRandomString(RandomStringConfig $randomStringConfig, callable $assert): void
    {
        $sut = new RandomStringGenerator();
        $length = self::getPrivatePropertyValue($randomStringConfig, 'length');

        $randomString1 = $sut->generate($randomStringConfig);
        $randomString2 = $sut->generate($randomStringConfig);

        self::assertSame($length, \mb_strlen($randomString1));
        self::assertSame($length, \mb_strlen($randomString2));
        self::assertNotSame($randomString1, $randomString2);
        $assert($randomString1);
        $assert($randomString2);
    }

    private static function assertAlphabetExcluded(Alphabet $alphabet, string $randomString): void
    {
        foreach (\str_split($alphabet->value) as $char) {
            self::assertFalse(\str_contains($randomString, $char));
        }
    }

    private static function assertIncludesOnly(Alphabet|string $alphabet, string $randomString): void
    {
        $alphabet = \preg_quote(\is_string($alphabet) ? $alphabet : $alphabet->value, '#');

        self::assertDoesNotMatchRegularExpression(\sprintf('#[^%s]#', $alphabet), $randomString);
    }
}
