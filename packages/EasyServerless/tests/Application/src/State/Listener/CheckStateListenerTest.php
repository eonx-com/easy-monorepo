<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\State\Listener;

use EonX\EasyServerless\Aws\HttpHandler\SymfonyHttpHandler;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyServerless\Tests\Fixture\App\Checker\SomeStateChecker;
use EonX\EasyServerless\Tests\Fixture\App\Listener\TerminateListener;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use RuntimeException;

final class CheckStateListenerTest extends AbstractApplicationTestCase
{
    public function testStateIsNotCheckedOutsideLambda(): void
    {
        self::handleHttpEvent('/cookies');
        self::getService(SomeStateChecker::class)->invalidate();

        self::getService(SymfonyHttpHandler::class)->afterInvoke();

        self::assertSame(['/cookies'], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testTerminateSucceedsInLambdaWhenStateIsValid(): void
    {
        self::handleHttpEvent('/cookies');

        self::getService(SymfonyHttpHandler::class)->afterInvoke();

        self::assertSame(['/cookies'], self::getService(TerminateListener::class)->getTerminatedPaths());
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testTerminateThrowsInLambdaWhenStateIsNotValid(): void
    {
        self::handleHttpEvent('/cookies');
        self::getService(SomeStateChecker::class)->invalidate();

        $this->expectExceptionObject(new RuntimeException('Some state is not valid.'));

        self::getService(SymfonyHttpHandler::class)->afterInvoke();
    }
}
