<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Laravel;

use EonX\EasyDoctrine\Laravel\EasyDoctrineServiceProvider;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use Illuminate\Config\Repository as ConfigRepository;
use Illuminate\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class EasyDoctrineServiceProviderTest extends AbstractUnitTestCase
{
    public function testItPublishesTheConfigFile(): void
    {
        $app = new Application(__DIR__);
        $app->instance('config', new ConfigRepository());
        $app->register(EasyDoctrineServiceProvider::class);

        $app->boot();
        $publishedPaths = ServiceProvider::pathsToPublish(EasyDoctrineServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-doctrine.php')], \array_values($publishedPaths));
        self::assertFileExists((string) \array_key_first($publishedPaths));
    }
}
