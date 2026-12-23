<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Unit\Provider;

use EonX\EasyNotification\Provider\CachedConfigProvider;
use EonX\EasyNotification\Tests\Stub\Provider\ConfigProviderStub;
use EonX\EasyNotification\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class CachedConfigProviderTest extends AbstractUnitTestCase
{
    public function testCachePreventCallingDecoratedProvider(): void
    {
        $defaultConfig = static::$defaultConfig;
        $stub = new ConfigProviderStub($defaultConfig);
        $cachedConfigProvider = new CachedConfigProvider(new ArrayAdapter(), $stub, 10, 'some-key');

        $cachedConfigProvider->provide('my-api-key', $defaultConfig['externalId']);
        $cachedConfigProvider->provide('my-api-key', $defaultConfig['externalId']);
        $cachedConfigProvider->provide('my-api-key-1', $defaultConfig['externalId']);

        self::assertEquals(2, $stub->getCalled());
    }

    public function testConfigIsCachedSeparatelyForEachKeyPrefix(): void
    {
        $cache = new ArrayAdapter();
        $stub = new ConfigProviderStub(static::$defaultConfig);

        new CachedConfigProvider($cache, $stub, 10, 'some-key')
            ->provide('some-api-key', 'some-provider');
        new CachedConfigProvider($cache, $stub, 10, 'another-key')
            ->provide('some-api-key', 'some-provider');

        self::assertSame(2, $stub->getCalled());
    }

    public function testConfigIsCachedSeparatelyForEachProvider(): void
    {
        $stub = new ConfigProviderStub(static::$defaultConfig);
        $sut = new CachedConfigProvider(new ArrayAdapter(), $stub, 10, 'some-key');

        $sut->provide('some-api-key', 'some-provider');
        $sut->provide('some-api-key', 'another-provider');

        self::assertSame(2, $stub->getCalled());
    }
}
