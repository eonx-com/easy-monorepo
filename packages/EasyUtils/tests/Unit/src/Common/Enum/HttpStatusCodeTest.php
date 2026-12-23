<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Enum;

use EonX\EasyUtils\Common\Enum\HttpStatusCode;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;

final class HttpStatusCodeTest extends AbstractUnitTestCase
{
    public function testDescriptionReturnsNullWhenStatusHasNoText(): void
    {
        $result = HttpStatusCode::Reserved->description();

        self::assertNull($result);
    }

    public function testDescriptionReturnsStatusText(): void
    {
        $result = HttpStatusCode::NotFound->description();

        self::assertSame('Not Found', $result);
    }
}
