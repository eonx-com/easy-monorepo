<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\Job;

use Doctrine\Persistence\ManagerRegistry;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class CountManagedEntitiesJob implements ShouldQueue
{
    public function handle(ManagerRegistry $managerRegistry, Repository $cache): void
    {
        $counts = [];

        /** @var \Doctrine\ORM\EntityManagerInterface $manager */
        foreach ($managerRegistry->getManagers() as $name => $manager) {
            $counts[$name] = $manager->getUnitOfWork()
                ->size();
        }

        $cache->forever('managed_entities_counts', $counts);
    }
}
