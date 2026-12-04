<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Stub\TypeProvider;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeProvider;
use Generator;
use IteratorAggregate;

/**
 * @implements \IteratorAggregate<string, \Doctrine\DBAL\Types\Type>
 */
final class GlobalFallbackTypeProviderStub implements TypeProvider, IteratorAggregate
{
    public function get(string $name): Type
    {
        return $this->getGlobalTypeProvider()
            ->get($name);
    }

    public function getIterator(): Generator
    {
        yield from $this->getGlobalTypeProvider();
    }

    public function has(string $name): bool
    {
        return $this->getGlobalTypeProvider()
            ->has($name);
    }

    /**
     * Mimics DoctrineBundle's TypeProviderGlobalFallback, which falls back to the global type registry.
     */
    private function getGlobalTypeProvider(): TypeProvider
    {
        return new Configuration()
            ->getTypeProvider();
    }
}
