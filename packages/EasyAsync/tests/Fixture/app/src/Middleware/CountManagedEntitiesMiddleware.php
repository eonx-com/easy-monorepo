<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\Middleware;

use Doctrine\ORM\EntityManagerInterface;
use LogicException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\MiddlewareInterface;
use Symfony\Component\Messenger\Middleware\StackInterface;

final class CountManagedEntitiesMiddleware implements MiddlewareInterface
{
    private ?int $managedEntitiesCount = null;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function getManagedEntitiesCount(): int
    {
        return $this->managedEntitiesCount ?? throw new LogicException('Middleware was not called');
    }

    public function handle(Envelope $envelope, StackInterface $stack): Envelope
    {
        $this->managedEntitiesCount = $this->entityManager->getUnitOfWork()
            ->size();

        return $stack->next()
            ->handle($envelope, $stack);
    }
}
