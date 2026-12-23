<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Throwable;

final class ThrowableListener
{
    private ?Throwable $throwable = null;

    public function failWith(Throwable $throwable): void
    {
        $this->throwable = $throwable;
    }

    /**
     * @throws \Throwable
     */
    #[AsEventListener(priority: 1)]
    public function onException(ExceptionEvent $event): void
    {
        if ($this->throwable !== null) {
            throw $this->throwable;
        }
    }

    /**
     * @throws \Throwable
     */
    #[AsEventListener]
    public function onRequest(RequestEvent $event): void
    {
        if ($this->throwable !== null) {
            throw $this->throwable;
        }
    }
}
