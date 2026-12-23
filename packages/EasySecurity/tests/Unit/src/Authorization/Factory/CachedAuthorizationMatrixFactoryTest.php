<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Authorization\Factory;

use EonX\EasySecurity\Authorization\Factory\CachedAuthorizationMatrixFactory;
use EonX\EasySecurity\Tests\Stub\Factory\AuthorizationMatrixFactoryStub;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class CachedAuthorizationMatrixFactoryTest extends AbstractUnitTestCase
{
    public function testCacheWorking(): void
    {
        $cache = new ArrayAdapter();
        $stub = new AuthorizationMatrixFactoryStub();
        $factory = new CachedAuthorizationMatrixFactory($cache, $stub);

        $matrix = $factory->create();
        $cachedMatrix = $factory->create();

        self::assertEquals($matrix, $cachedMatrix);
        self::assertSame(1, $stub->getCalls());
    }

    public function testFactoriesWithDifferentKeysDoNotShareCache(): void
    {
        $cache = new ArrayAdapter();
        $stub = new AuthorizationMatrixFactoryStub();

        new CachedAuthorizationMatrixFactory($cache, $stub, 'some-key')
            ->create();
        new CachedAuthorizationMatrixFactory($cache, $stub, 'another-key')
            ->create();

        self::assertSame(2, $stub->getCalls());
    }
}
