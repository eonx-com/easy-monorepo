<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Laravel;

use EonX\EasyDoctrine\Laravel\EasyDoctrineServiceProvider;
use Illuminate\Support\ServiceProvider;

final class EasyDoctrineServiceProviderTest extends AbstractLaravelTestCase
{
    public function testItPublishesTheConfigFile(): void
    {
        $app = $this->getApp();

        $app->boot();
        $publishedPaths = ServiceProvider::pathsToPublish(EasyDoctrineServiceProvider::class);

        self::assertSame(
            [
                \dirname(__DIR__, 3) . '/laravel/config/easy-doctrine.php' => $app->basePath(
                    'config/easy-doctrine.php'
                ),
            ],
            $publishedPaths
        );
    }
}
