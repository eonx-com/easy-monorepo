<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Laravel\Middleware;

use EonX\EasyServerless\Laravel\Middleware\SecurityHeadersResponseMiddleware;
use EonX\EasyServerless\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pipeline\Pipeline;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class SecurityHeadersResponseMiddlewareTest extends AbstractLaravelTestCase
{
    public function testHeadersAreNotSetOutsideLambda(): void
    {
        $response = $this->handle(new Response());

        self::assertInstanceOf(Response::class, $response);
        self::assertFalse($response->headers->has('x-content-type-options'));
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testHeadersAreSetInLambda(): void
    {
        $response = $this->handle(new Response());

        self::assertInstanceOf(Response::class, $response);
        self::assertSame('nosniff', $response->headers->get('x-content-type-options'));
    }

    #[WithEnvironmentVariable('LAMBDA_TASK_ROOT', '/var/task')]
    public function testResultThatIsNotResponseIsKeptInLambda(): void
    {
        self::assertSame('some-result', $this->handle('some-result'));
    }

    private function handle(mixed $result): mixed
    {
        return new Pipeline($this->getApplication())
            ->send(new Request())
            ->through([SecurityHeadersResponseMiddleware::class])
            ->then(static fn(): mixed => $result);
    }
}
