<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Stub\Ignorer;

use EonX\EasyErrorHandler\Bugsnag\Ignorer\BugsnagExceptionIgnorerInterface;
use Throwable;
use UnderflowException;

final class BugsnagExceptionIgnorerStub implements BugsnagExceptionIgnorerInterface
{
    public function shouldIgnore(Throwable $throwable): bool
    {
        return $throwable instanceof UnderflowException;
    }
}
