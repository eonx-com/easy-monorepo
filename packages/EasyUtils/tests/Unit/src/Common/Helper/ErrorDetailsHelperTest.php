<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Unit\Common\Helper;

use EonX\EasyUtils\Common\Helper\ErrorDetailsHelper;
use EonX\EasyUtils\Tests\Unit\AbstractUnitTestCase;
use RuntimeException;

final class ErrorDetailsHelperTest extends AbstractUnitTestCase
{
    public function testResolveSimpleDetailsReturnsTraceWithoutArgumentsByDefault(): void
    {
        $previousValue = (string) \ini_set('zend.exception_ignore_args', '0');

        try {
            $throwable = $this->createThrowable('some-secret');
        } finally {
            \ini_set('zend.exception_ignore_args', $previousValue);
        }

        $result = ErrorDetailsHelper::resolveSimpleDetails($throwable);

        self::assertSame(['some-secret'], $throwable->getTrace()[0]['args'] ?? null);
        self::assertSame('createThrowable', $result['trace'][0]['function']);
        self::assertSame([], \array_column($result['trace'], 'args'));
    }

    public function testResolveSimpleDetailsSucceedsWithoutTrace(): void
    {
        $line = __LINE__ + 1;
        $throwable = new RuntimeException('some-message', 123);

        $result = ErrorDetailsHelper::resolveSimpleDetails($throwable, false);

        self::assertSame(
            [
                'class' => RuntimeException::class,
                'code' => 123,
                'file' => __FILE__,
                'line' => $line,
                'message' => 'some-message',
            ],
            $result
        );
    }

    private function createThrowable(string $argument): RuntimeException
    {
        return new RuntimeException('Failed with ' . \strlen($argument));
    }
}
