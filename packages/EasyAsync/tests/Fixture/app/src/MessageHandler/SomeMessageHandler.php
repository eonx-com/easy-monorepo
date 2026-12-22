<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SomeMessageHandler
{
    private int $handledCount = 0;

    private ?int $managedEntitiesCount = null;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function __invoke(SomeMessage $message): void
    {
        $this->handledCount++;
        $this->managedEntitiesCount = $this->entityManager->getUnitOfWork()
            ->size();
    }

    public function getHandledCount(): int
    {
        return $this->handledCount;
    }

    public function getManagedEntitiesCount(): ?int
    {
        return $this->managedEntitiesCount;
    }
}
