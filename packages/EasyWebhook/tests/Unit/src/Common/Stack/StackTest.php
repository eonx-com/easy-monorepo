<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Stack;

use EonX\EasyWebhook\Common\Exception\InvalidStackIndexException;
use EonX\EasyWebhook\Common\Exception\NoNextMiddlewareException;
use EonX\EasyWebhook\Common\Middleware\MethodMiddleware;
use EonX\EasyWebhook\Common\Stack\Stack;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use stdClass;

final class StackTest extends AbstractUnitTestCase
{
    public function testGetMiddlewareSkipsOtherObjects(): void
    {
        $middleware = new MethodMiddleware();
        $stack = new Stack([new stdClass(), $middleware]);

        $result = $stack->getMiddleware();

        self::assertSame([$middleware], $result);
    }

    public function testNextThrowsExceptionIfNoMiddlewareIsLeft(): void
    {
        $stack = new Stack([new MethodMiddleware()]);
        $stack->next();

        $this->expectException(NoNextMiddlewareException::class);
        $this->expectExceptionMessage('No next middleware for index 1');

        $stack->next();
    }

    public function testRewindToThrowsExceptionIfIndexNotPositive(): void
    {
        $this->expectException(InvalidStackIndexException::class);
        $this->expectExceptionMessage('Stack index must be positive, -1 given');

        new Stack([])->rewindTo(-1);
    }
}
