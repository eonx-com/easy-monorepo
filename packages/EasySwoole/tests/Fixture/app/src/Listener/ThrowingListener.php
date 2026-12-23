<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\App\Listener;

use RuntimeException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

final class ThrowingListener
{
    #[AsEventListener(priority: 1000)]
    public function onException(ExceptionEvent $event): void
    {
        if ($event->getRequest()->getPathInfo() === '/exception-listener-failure') {
            throw new RuntimeException('Some exception listener error');
        }
    }

    #[AsEventListener]
    public function onTerminate(TerminateEvent $event): void
    {
        if ($event->getRequest()->query->has('terminate-listener-failure')) {
            throw new RuntimeException('Some terminate listener error');
        }
    }
}
