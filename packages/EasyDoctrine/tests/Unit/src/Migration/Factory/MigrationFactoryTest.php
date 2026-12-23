<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Migration\Factory;

use Doctrine\Migrations\AbstractMigration;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Version\Version;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyDoctrine\Tests\Fixture\App\Migration\AwareMigration;
use EonX\EasyDoctrine\Tests\Fixture\App\Migration\SimpleMigration;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;

final class MigrationFactoryTest extends AbstractUnitTestCase
{
    public function testCreateVersionSetsEnvironmentAndExpectedConnection(): void
    {
        self::bootKernel(['environment' => 'migrations']);

        $result = self::getMigration(AwareMigration::class);

        self::assertInstanceOf(AwareMigration::class, $result);
        self::assertSame('migrations', $result->getEnvironment());
        self::assertSame(
            self::getService(ManagerRegistry::class)->getConnection('other'),
            $result->getExpectedConnection()
        );
    }

    public function testCreateVersionSucceedsWithSimpleMigration(): void
    {
        self::bootKernel(['environment' => 'migrations']);

        $result = self::getMigration(SimpleMigration::class);

        self::assertInstanceOf(SimpleMigration::class, $result);
    }

    /**
     * @param class-string<\Doctrine\Migrations\AbstractMigration> $migrationClass
     */
    private static function getMigration(string $migrationClass): AbstractMigration
    {
        $dependencyFactory = self::getService('doctrine.migrations.dependency_factory');
        self::assertInstanceOf(DependencyFactory::class, $dependencyFactory);

        return $dependencyFactory->getMigrationRepository()
            ->getMigration(new Version($migrationClass))
            ->getMigration();
    }
}
