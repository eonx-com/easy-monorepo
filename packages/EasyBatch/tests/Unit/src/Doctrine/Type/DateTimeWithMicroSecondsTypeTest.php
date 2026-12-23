<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Doctrine\Type;

use EonX\EasyBatch\Doctrine\Type\DateTimeWithMicroSecondsType;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;

final class DateTimeWithMicroSecondsTypeTest extends AbstractUnitTestCase
{
    public function testGetNameReturnsNameOfType(): void
    {
        self::assertSame('datetime_with_microseconds', new DateTimeWithMicroSecondsType()->getName());
    }
}
