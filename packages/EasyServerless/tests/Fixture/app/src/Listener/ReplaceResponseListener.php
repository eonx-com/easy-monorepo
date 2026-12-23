<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

#[AsEventListener(priority: -5_000)]
final class ReplaceResponseListener
{
    public function __invoke(ResponseEvent $event): void
    {
        if ($event->getRequest()->query->has('replace')) {
            $event->setResponse(new Response('replaced'));
        }
    }
}
