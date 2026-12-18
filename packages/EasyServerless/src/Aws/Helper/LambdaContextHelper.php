<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Aws\Helper;

final class LambdaContextHelper
{
    public static function getAbsolutePath(string $path): string
    {
        return \sprintf(
            '%s%s%s',
            self::getTaskRoot(),
            self::inLambda() ? '/' : '',
            $path
        );
    }

    public static function getDeadlineInMilliseconds(): ?int
    {
        $deadline = (int) (self::getInvocationContext()['deadlineMs'] ?? 0);

        return $deadline > 0 ? $deadline : null;
    }

    public static function getHandler(): ?string
    {
        $handler = \getenv('_HANDLER');

        return \is_string($handler) && $handler !== '' ? $handler : null;
    }

    public static function getInvocationContext(): array
    {
        /** @var string $lambdaInvocationContext */
        $lambdaInvocationContext = $_SERVER['LAMBDA_INVOCATION_CONTEXT'] ?? '[]';

        return (array) \json_decode($lambdaInvocationContext, true);
    }

    public static function getRemainingTimeInMilliseconds(): int
    {
        return (self::getDeadlineInMilliseconds() ?? 0) - (int) (\microtime(true) * 1000);
    }

    public static function getRequestContext(): array
    {
        /** @var string $lambdaRequestContext */
        $lambdaRequestContext = $_SERVER['LAMBDA_REQUEST_CONTEXT'] ?? '[]';

        return (array) \json_decode($lambdaRequestContext, true);
    }

    public static function getTaskRoot(): ?string
    {
        $taskRoot = \getenv('LAMBDA_TASK_ROOT');

        return \is_string($taskRoot) && $taskRoot !== '' ? $taskRoot : null;
    }

    public static function inLambda(): bool
    {
        return self::getTaskRoot() !== null;
    }

    public static function inLocalLambda(): bool
    {
        return isset($_SERVER['AWS_SAM_LOCAL']);
    }

    public static function inRemoteLambda(): bool
    {
        return self::inLambda() === true && self::inLocalLambda() === false;
    }

    public static function inSnapStartLambda(): bool
    {
        return self::inRemoteLambda() && \getenv('AWS_LAMBDA_INITIALIZATION_TYPE') === 'snap-start';
    }
}
