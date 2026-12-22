<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Aws\Kernel;

use Bref\Bref;
use Bref\Context\Context;
use EonX\EasyServerless\Aws\HttpHandler\SymfonyHttpHandler;
use EonX\EasyServerless\Messenger\SqsHandler\SqsHandler;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyServerless\Tests\Fixture\App\Listener\TerminateListener;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class AbstractServerlessHttpKernelTest extends AbstractApplicationTestCase
{
    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testKernelIsNotTerminatedAfterInvocationOfAnotherHandler(): void
    {
        self::handleHttpEvent('/cookies');

        Bref::events()->afterInvoke(self::getService(SqsHandler::class), [], Context::fake(), null);

        self::assertSame([], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    public function testKernelIsNotTerminatedAfterInvocationOutsideLambda(): void
    {
        self::handleHttpEvent('/cookies');

        Bref::events()->afterInvoke(self::getService(SymfonyHttpHandler::class), [], Context::fake(), null);

        self::assertSame([], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testKernelIsTerminatedAfterInvocationOfHttpHandler(): void
    {
        self::handleHttpEvent('/cookies');

        Bref::events()->afterInvoke(self::getService(SymfonyHttpHandler::class), [], Context::fake(), null);

        self::assertSame(['/cookies'], self::getService(TerminateListener::class)->getTerminatedPaths());
    }
}
