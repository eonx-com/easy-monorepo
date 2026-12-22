<?php
declare(strict_types=1);

namespace EonX\EasyRandom\Tests\Unit\ValueObject;

use EonX\EasyRandom\Constraint\CallbackRandomStringConstraint;
use EonX\EasyRandom\Enum\Alphabet;
use EonX\EasyRandom\Exception\InvalidAlphabetException;
use EonX\EasyRandom\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyRandom\ValueObject\RandomStringConfig;
use PHPUnit\Framework\Attributes\DataProvider;

final class RandomStringConfigTest extends AbstractUnitTestCase
{
    /**
     * @see testExcludeSucceeds
     * @see testIncludeSucceeds
     */
    public static function provideAlphabets(): iterable
    {
        foreach (Alphabet::cases() as $alphabet) {
            yield $alphabet->name => [
                'alphabet' => $alphabet,
            ];
        }
    }

    /**
     * @see testResolveLengthSucceeds
     */
    public static function providePrefixesAndSuffixes(): iterable
    {
        yield 'No prefix and no suffix' => [
            'prefix' => null,
            'suffix' => null,
            'expectedLength' => 16,
        ];

        yield 'Prefix only' => [
            'prefix' => 'eonx_',
            'suffix' => null,
            'expectedLength' => 11,
        ];

        yield 'Suffix only' => [
            'prefix' => null,
            'suffix' => '_id',
            'expectedLength' => 13,
        ];

        yield 'Prefix and suffix' => [
            'prefix' => 'eonx_',
            'suffix' => '_id',
            'expectedLength' => 8,
        ];

        yield 'Multibyte prefix' => [
            'prefix' => 'éà_',
            'suffix' => null,
            'expectedLength' => 13,
        ];
    }

    public function testAlphabetOverridesIncludesAndExcludes(): void
    {
        $sut = new RandomStringConfig(8)
            ->excludeUppercase()
            ->alphabet('EONX');

        $result = $sut->resolveAlphabet();

        self::assertSame('EONX', $result);
    }

    public function testClearRemovesIncludesAndExcludes(): void
    {
        $sut = new RandomStringConfig(8)
            ->excludeVowel()
            ->clear()
            ->includeUppercase();

        $result = $sut->resolveAlphabet();

        self::assertSame('ABCDEFGHIJKLMNOPQRSTUVWXYZ', $result);
    }

    public function testDefaultValues(): void
    {
        $sut = new RandomStringConfig(8);

        self::assertSame([], $sut->getConstraints());
        self::assertSame(100, $sut->getMaxAttempts());
        self::assertNull($sut->getPrefix());
        self::assertNull($sut->getSuffix());
        self::assertSame(8, $sut->resolveLength());
        self::assertSame(
            '-[]\\;\',./!()_{}:"<>?abcdefghijklmnopqrstuvwxyz0123456789ILOQS$=~@#%^&*+|ABCDEFGHJKMNPRTUVWXYZ',
            $sut->resolveAlphabet()
        );
    }

    #[DataProvider('provideAlphabets')]
    public function testExcludeSucceeds(Alphabet $alphabet): void
    {
        $method = 'exclude' . $alphabet->name;
        $allCharacters = \str_split(new RandomStringConfig(8)->resolveAlphabet());
        $sut = new RandomStringConfig(8);

        $result = $sut->{$method}();

        self::assertSame($sut, $result);
        self::assertSame(
            \implode('', \array_diff($allCharacters, \str_split($alphabet->value))),
            $sut->resolveAlphabet()
        );
    }

    #[DataProvider('provideAlphabets')]
    public function testIncludeSucceeds(Alphabet $alphabet): void
    {
        $method = 'include' . $alphabet->name;
        $sut = new RandomStringConfig(8)
            ->clear()
            ->exclude($alphabet);

        $result = $sut->{$method}();

        self::assertSame($sut, $result);
        self::assertSame($alphabet->value, $sut->resolveAlphabet());
    }

    public function testInvalidAlphabetExceptionThrown(): void
    {
        $this->expectException(InvalidAlphabetException::class);
        $sut = new RandomStringConfig(8)
            ->alphabet('');

        $sut->resolveAlphabet();
    }

    public function testInvalidAlphabetExceptionThrownWhenNothingIsIncluded(): void
    {
        $sut = new RandomStringConfig(8)
            ->clear();
        $this->expectException(InvalidAlphabetException::class);
        $this->expectExceptionMessage('Alphabet to generate random string cannot be empty');

        $sut->resolveAlphabet();
    }

    #[DataProvider('providePrefixesAndSuffixes')]
    public function testResolveLengthSucceeds(?string $prefix, ?string $suffix, int $expectedLength): void
    {
        $sut = new RandomStringConfig(16);

        if ($prefix !== null) {
            $sut->prefix($prefix);
        }

        if ($suffix !== null) {
            $sut->suffix($suffix);
        }

        $result = $sut->resolveLength();

        self::assertSame($expectedLength, $result);
        self::assertSame($prefix, $sut->getPrefix());
        self::assertSame($suffix, $sut->getSuffix());
    }

    public function testSettersSucceed(): void
    {
        $constraints = [new CallbackRandomStringConstraint(\ctype_digit(...))];

        $sut = new RandomStringConfig(8)
            ->constraints($constraints)
            ->maxAttempts(10);

        self::assertSame($constraints, $sut->getConstraints());
        self::assertSame(10, $sut->getMaxAttempts());
    }

    public function testUserFriendlySucceeds(): void
    {
        $sut = new RandomStringConfig(8)
            ->userFriendly();

        $result = $sut->resolveAlphabet();

        self::assertSame('2346789BCDFGHJKMNPRTVWXYZ', $result);
    }
}
