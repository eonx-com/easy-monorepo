<?php
declare(strict_types=1);

namespace EonX\EasyRequestResponseLogging\Tests\Fixture\App\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

#[AsEventListener(event: ResponseEvent::class, method: 'afterResponseIsHandled', priority: -1100)]
#[AsEventListener(event: ResponseEvent::class, method: 'beforeResponseIsHandled', priority: -1000)]
#[AsEventListener(event: TerminateEvent::class, method: 'afterLogging', priority: -1100)]
#[AsEventListener(event: TerminateEvent::class, method: 'beforeLogging', priority: -1000)]
final class AroundLoggingListener
{
    public const string AFTER_LOGGING_HEADER = 'X-After-Logging';

    public const string BEFORE_LOGGING_HEADER = 'X-Before-Logging';

    public const string HEADER = 'X-Around-Logging';

    public function afterLogging(TerminateEvent $event): void
    {
        $event->getResponse()
            ->headers
            ->set(self::AFTER_LOGGING_HEADER, '1');
    }

    public function afterResponseIsHandled(ResponseEvent $event): void
    {
        $this->moveRequestTime($event, 60);
    }

    public function beforeLogging(TerminateEvent $event): void
    {
        $event->getResponse()
            ->headers
            ->set(self::BEFORE_LOGGING_HEADER, '1');
    }

    public function beforeResponseIsHandled(ResponseEvent $event): void
    {
        $this->moveRequestTime($event, 5);
    }

    private function moveRequestTime(ResponseEvent $event, int $seconds): void
    {
        if ($event->getRequest()->headers->has(self::HEADER)) {
            $event->getRequest()
                ->server
                ->set('REQUEST_TIME_FLOAT', \microtime(true) - $seconds);
        }
    }
}
