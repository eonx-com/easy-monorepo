<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Math\Normalizer;

use EonX\EasyUtils\Math\Normalizer\IntegerNumberNormalizer;
use EonX\EasyUtils\Math\ValueObject\Number;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use stdClass;
use Symfony\Component\Serializer\Exception\InvalidArgumentException;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Serializer;

final class IntegerNumberNormalizerTest extends AbstractUnitTestCase
{
    public function testDenormalizeSucceeds(): void
    {
        $serializer = new Serializer([new IntegerNumberNormalizer()]);

        $result = $serializer->denormalize('100', Number::class);

        self::assertEquals(new Number('100'), $result);
    }

    public function testDenormalizeSucceedsWithNull(): void
    {
        $sut = new IntegerNumberNormalizer();

        $result = $sut->denormalize(null, Number::class);

        self::assertNull($result);
    }

    public function testDenormalizeThrowsExceptionWhenTypeIsNotNumber(): void
    {
        $serializer = new Serializer([new IntegerNumberNormalizer()]);
        $this->expectException(NotNormalizableValueException::class);
        $this->expectExceptionMessage(
            'Could not denormalize object of type "stdClass", no supporting normalizer found.'
        );

        $serializer->denormalize('100', stdClass::class);
    }

    public function testNormalizeSucceeds(): void
    {
        $serializer = new Serializer([new IntegerNumberNormalizer()]);

        $result = $serializer->normalize(new Number('100'));

        self::assertSame('100', $result);
    }

    public function testNormalizeThrowsExceptionWithNull(): void
    {
        $sut = new IntegerNumberNormalizer();
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The object type must be "Number".');

        $sut->normalize(null);
    }
}
