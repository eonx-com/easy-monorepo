<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\src\Aws\Helper;

use EonX\EasyServerless\Aws\Helper\LambdaContextHelper;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class LambdaContextHelperTest extends AbstractUnitTestCase
{
    private bool $hadInvocationContext = false;

    private mixed $originalInvocationContext = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hadInvocationContext = \array_key_exists('LAMBDA_INVOCATION_CONTEXT', $_SERVER);
        $this->originalInvocationContext = $_SERVER['LAMBDA_INVOCATION_CONTEXT'] ?? null;
    }

    protected function tearDown(): void
    {
        unset($_SERVER['LAMBDA_INVOCATION_CONTEXT']);

        if ($this->hadInvocationContext) {
            $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = $this->originalInvocationContext;
        }

        parent::tearDown();
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testGetAbsolutePathReturnsPathInTaskRootInLambda(): void
    {
        self::assertSame('/var/task/some/path', LambdaContextHelper::getAbsolutePath('some/path'));
    }

    public function testGetAbsolutePathReturnsSamePathOutsideLambda(): void
    {
        self::assertSame('some/path', LambdaContextHelper::getAbsolutePath('some/path'));
    }

    public function testGetDeadlineInMillisecondsReturnsDeadline(): void
    {
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = '{"deadlineMs":1765000000000}';

        self::assertSame(1765000000000, LambdaContextHelper::getDeadlineInMilliseconds());
    }

    public function testGetDeadlineInMillisecondsReturnsNullWhenDeadlineIsAbsent(): void
    {
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = '{"awsRequestId":"request-id"}';

        self::assertNull(LambdaContextHelper::getDeadlineInMilliseconds());
    }

    public function testGetDeadlineInMillisecondsReturnsNullWhenDeadlineIsZero(): void
    {
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = '{"deadlineMs":0}';

        self::assertNull(LambdaContextHelper::getDeadlineInMilliseconds());
    }

    public function testGetDeadlineInMillisecondsReturnsNullWithoutInvocationContext(): void
    {
        unset($_SERVER['LAMBDA_INVOCATION_CONTEXT']);

        self::assertNull(LambdaContextHelper::getDeadlineInMilliseconds());
    }

    public function testGetInvocationContextSucceeds(): void
    {
        LambdaContextHelper::getInvocationContext();

        // @phpstan-ignore-next-line Make fake assert to mark test as used assertion
        self::assertTrue(true);
    }

    public function testGetRemainingTimeInMillisecondsIsNegativeWithoutInvocationContext(): void
    {
        unset($_SERVER['LAMBDA_INVOCATION_CONTEXT']);

        self::assertLessThan(0, LambdaContextHelper::getRemainingTimeInMilliseconds());
    }

    public function testGetRemainingTimeInMillisecondsSucceeds(): void
    {
        $_SERVER['LAMBDA_INVOCATION_CONTEXT'] = \json_encode(
            ['deadlineMs' => (int) (\microtime(true) * 1000) + 60000],
            \JSON_THROW_ON_ERROR
        );

        $remainingTime = LambdaContextHelper::getRemainingTimeInMilliseconds();

        self::assertGreaterThan(59000, $remainingTime);
        self::assertLessThanOrEqual(60000, $remainingTime);
    }

    public function testGetRequestContextSucceeds(): void
    {
        LambdaContextHelper::getRequestContext();

        // @phpstan-ignore-next-line Make fake assert to mark test as used assertion
        self::assertTrue(true);
    }
}
