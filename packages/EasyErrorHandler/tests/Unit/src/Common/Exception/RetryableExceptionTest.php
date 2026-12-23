<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Exception;

use EonX\EasyErrorHandler\Common\Exception\RetryableException;
use Exception;
use PHPUnit\Framework\TestCase;

final class RetryableExceptionTest extends TestCase
{
    public function testFromThrowableDoesNotWrapRetryableException(): void
    {
        $retryableException = new RetryableException(new Exception('Some message'), true);

        $result = RetryableException::fromThrowable($retryableException, false);

        self::assertSame($retryableException, $result);
        self::assertTrue($result->willRetry());
    }
}
