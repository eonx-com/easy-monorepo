<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Listener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

#[AsEventListener]
final class TerminateListener
{
    /**
     * @var string[]
     */
    private array $terminatedPaths = [];

    public function __invoke(TerminateEvent $event): void
    {
        $this->terminatedPaths[] = $event->getRequest()
            ->getPathInfo();
    }

    /**
     * @return string[]
     */
    public function getTerminatedPaths(): array
    {
        return $this->terminatedPaths;
    }
}
