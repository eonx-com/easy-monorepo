<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\Listener;

use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Messenger\Event\WorkerMessageReceivedEvent;

#[AsEventListener(priority: 1_000)]
final class WorkerMessageReceivedListener
{
    private ?bool $isConnectionOpen = null;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(WorkerMessageReceivedEvent $event): void
    {
        $this->isConnectionOpen = $this->entityManager->getConnection()
            ->isConnected();
    }

    public function isConnectionOpen(): bool
    {
        return $this->isConnectionOpen ?? throw new LogicException('Event was not received');
    }
}
