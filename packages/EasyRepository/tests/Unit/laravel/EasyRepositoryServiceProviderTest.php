<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Laravel;

use EonX\EasyRepository\Laravel\EasyRepositoryServiceProvider;
use EonX\EasyRepository\Repository\DatabaseRepositoryInterface;
use EonX\EasyRepository\Repository\ObjectRepositoryInterface;
use EonX\EasyRepository\Tests\Stub\Repository\EloquentItemRepositoryStub;
use Illuminate\Support\ServiceProvider;
use LogicException;

final class EasyRepositoryServiceProviderTest extends AbstractLaravelTestCase
{
    public function testEmptyRepositoriesListException(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No repositories to register.');

        $this->getApplication();
    }

    public function testItPublishesConfigFile(): void
    {
        $app = $this->getApplication([
            ObjectRepositoryInterface::class => EloquentItemRepositoryStub::class,
        ]);

        $paths = ServiceProvider::pathsToPublish(EasyRepositoryServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-repository.php')], \array_values($paths));
        self::assertFileExists((string) \array_key_first($paths));
    }

    public function testItReturnsNewRepositoryEachTime(): void
    {
        $app = $this->getApplication([
            ObjectRepositoryInterface::class => EloquentItemRepositoryStub::class,
        ]);

        self::assertNotSame($app->get(ObjectRepositoryInterface::class), $app->get(ObjectRepositoryInterface::class));
    }

    public function testRegisterRepositoriesSuccessfully(): void
    {
        $this->getApplication([
            DatabaseRepositoryInterface::class => EloquentItemRepositoryStub::class,
            ObjectRepositoryInterface::class => EloquentItemRepositoryStub::class,
        ]);

        $this->assertInstanceInApp(EloquentItemRepositoryStub::class, DatabaseRepositoryInterface::class);
        $this->assertInstanceInApp(EloquentItemRepositoryStub::class, ObjectRepositoryInterface::class);
    }
}
