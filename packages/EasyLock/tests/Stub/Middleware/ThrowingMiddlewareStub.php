<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Middleware;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;
use Throwable;

final readonly class ThrowingMiddlewareStub implements MiddlewareInterface
{
    public function __construct(
        private Throwable $throwable,
    ) {
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        throw $this->throwable;
    }
}
