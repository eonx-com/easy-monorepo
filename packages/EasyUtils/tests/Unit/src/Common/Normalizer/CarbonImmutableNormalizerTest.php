<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Normalizer;

use Carbon\CarbonImmutable;
use EonX\EasyUtils\Common\Normalizer\CarbonImmutableNormalizer;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Serializer;

final class CarbonImmutableNormalizerTest extends AbstractUnitTestCase
{
    /**
     * @see testDenormalizeSucceeds
     */
    public static function provideDateTimeFormats(): iterable
    {
        yield 'Y-m-d H:i:s' => ['dateTime' => '2021-12-16 17:00:00'];

        yield 'Y-m-d' => ['dateTime' => '2021-12-16'];

        yield 'Y-m-d\TH:i:s.vp' => ['dateTime' => '2021-12-16T17:00:00.123Z'];

        yield 'Y-m-d\TH:i:sP' => ['dateTime' => '2021-12-16T17:00:00+07:00'];
    }

    #[DataProvider('provideDateTimeFormats')]
    public function testDenormalizeSucceeds(string $dateTime): void
    {
        $normalizer = new CarbonImmutableNormalizer(new DateTimeNormalizer());

        $result = $this->collectDeprecations(
            static fn(): CarbonImmutable => $normalizer->denormalize($dateTime, CarbonImmutable::class)
        );

        self::assertEquals(new CarbonImmutable($dateTime), $result['result']);
        self::assertSame([], $result['deprecations']);
    }

    public function testDenormalizeSucceedsWithFormatFromContext(): void
    {
        $normalizer = new CarbonImmutableNormalizer(new DateTimeNormalizer());

        $result = $normalizer->denormalize('16/12/2021 17:00', CarbonImmutable::class, null, [
            DateTimeNormalizer::FORMAT_KEY => 'd/m/Y H:i',
        ]);

        self::assertSame('2021-12-16 17:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testDenormalizeThrowsExceptionWhenDataDoesNotMatchFormatFromContext(): void
    {
        $normalizer = new CarbonImmutableNormalizer(new DateTimeNormalizer());

        $this->expectException(NotNormalizableValueException::class);
        $this->expectExceptionMessage('Parsing datetime string "2021-12-16 17:00:00" using format "Y-m-d"');

        $normalizer->denormalize('2021-12-16 17:00:00', CarbonImmutable::class, null, [
            DateTimeNormalizer::FORMAT_KEY => 'Y-m-d',
        ]);
    }

    public function testDenormalizeThrowsExceptionWithInvalidDate(): void
    {
        $normalizer = new CarbonImmutableNormalizer(new DateTimeNormalizer());

        $this->expectException(NotNormalizableValueException::class);
        $this->expectExceptionMessage('Failed to parse time string (not a date)');

        $normalizer->denormalize('not a date', CarbonImmutable::class);
    }

    public function testHasCacheableSupportsMethodSucceeds(): void
    {
        $normalizer = new CarbonImmutableNormalizer(new DateTimeNormalizer());

        $result = $normalizer->hasCacheableSupportsMethod();

        self::assertTrue($result);
    }

    public function testSerializerDenormalizesDateToCarbonImmutable(): void
    {
        $serializer = new Serializer([new CarbonImmutableNormalizer(new DateTimeNormalizer())]);

        $result = $serializer->denormalize('2021-12-16T17:00:00+07:00', CarbonImmutable::class);

        self::assertInstanceOf(CarbonImmutable::class, $result);
        self::assertSame('2021-12-16T17:00:00+07:00', $result->toAtomString());
    }

    public function testSerializerNormalizesDate(): void
    {
        $serializer = new Serializer([new CarbonImmutableNormalizer(new DateTimeNormalizer())]);

        $result = $serializer->normalize(new CarbonImmutable('2021-12-16T17:00:00+07:00'));

        self::assertSame('2021-12-16T17:00:00+07:00', $result);
    }

    /**
     * @template TResult
     *
     * @param callable(): TResult $callback
     *
     * @return array{result: TResult, deprecations: list<string>}
     */
    private function collectDeprecations(callable $callback): array
    {
        $deprecations = [];

        \set_error_handler(
            static function (int $level, string $message) use (&$deprecations): bool {
                $deprecations[] = $message;

                return true;
            },
            \E_USER_DEPRECATED
        );

        try {
            $result = $callback();
        } finally {
            \restore_error_handler();
        }

        return [
            'deprecations' => $deprecations,
            'result' => $result,
        ];
    }
}
