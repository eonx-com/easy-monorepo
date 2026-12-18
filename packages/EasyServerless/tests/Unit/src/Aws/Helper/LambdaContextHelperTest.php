<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\src\Aws\Helper;

use EonX\EasyServerless\Aws\Helper\LambdaContextHelper;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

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

    /**
     * @see testInSnapStartLambda
     */
    public static function provideInSnapStartLambdaData(): iterable
    {
        yield 'remote Lambda with SnapStart' => [
            'env' => [
                'AWS_LAMBDA_INITIALIZATION_TYPE' => 'snap-start',
                'LAMBDA_TASK_ROOT' => '/var/task',
            ],
            'server' => [],
            'expected' => true,
        ];
        yield 'remote Lambda on demand' => [
            'env' => [
                'AWS_LAMBDA_INITIALIZATION_TYPE' => 'on-demand',
                'LAMBDA_TASK_ROOT' => '/var/task',
            ],
            'server' => [],
            'expected' => false,
        ];
        yield 'remote Lambda with provisioned concurrency' => [
            'env' => [
                'AWS_LAMBDA_INITIALIZATION_TYPE' => 'provisioned-concurrency',
                'LAMBDA_TASK_ROOT' => '/var/task',
            ],
            'server' => [],
            'expected' => false,
        ];
        yield 'remote Lambda without initialization type' => [
            'env' => [
                'AWS_LAMBDA_INITIALIZATION_TYPE' => null,
                'LAMBDA_TASK_ROOT' => '/var/task',
            ],
            'server' => [],
            'expected' => false,
        ];
        yield 'local Lambda with SnapStart' => [
            'env' => [
                'AWS_LAMBDA_INITIALIZATION_TYPE' => 'snap-start',
                'LAMBDA_TASK_ROOT' => '/var/task',
            ],
            'server' => [
                'AWS_SAM_LOCAL' => 'true',
            ],
            'expected' => false,
        ];
        yield 'outside Lambda' => [
            'env' => [
                'AWS_LAMBDA_INITIALIZATION_TYPE' => 'snap-start',
                'LAMBDA_TASK_ROOT' => null,
            ],
            'server' => [],
            'expected' => false,
        ];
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

    /**
     * @param array<string, string|null> $env The null values unset the environment variables
     * @param array<string, string> $server
     */
    #[DataProvider('provideInSnapStartLambdaData')]
    #[RunInSeparateProcess]
    public function testInSnapStartLambda(array $env, array $server, bool $expected): void
    {
        foreach ($env as $name => $value) {
            \putenv($value === null ? $name : $name . '=' . $value);
        }
        foreach ($server as $name => $value) {
            $_SERVER[$name] = $value;
        }

        $result = LambdaContextHelper::inSnapStartLambda();

        self::assertSame($expected, $result);
    }
}
