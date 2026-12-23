<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Stub\Registry;

use Doctrine\Persistence\AbstractManagerRegistry;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\Proxy;

final class ManagerRegistryStub extends AbstractManagerRegistry
{
    /**
     * @param array<string, \Doctrine\Persistence\ObjectManager> $managers
     */
    public function __construct(
        private readonly array $managers,
    ) {
        $managerNames = \array_keys($managers);

        parent::__construct(
            'some-registry',
            [],
            \array_combine($managerNames, $managerNames),
            '',
            $managerNames[0] ?? '',
            Proxy::class
        );
    }

    protected function getService(string $name): ObjectManager
    {
        return $this->managers[$name];
    }

    protected function resetService(string $name): void {}
}
