<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit;

use Carbon\CarbonImmutable;
use Composer\InstalledVersions;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyDoctrine\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use EonX\EasyTest\Common\Trait\DatabaseEntityTrait;
use EonX\EasyTest\Common\Trait\ExceptionTrait;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractUnitTestCase extends KernelTestCase
{
    use ContainerServiceTrait;
    use DatabaseEntityTrait;
    use ExceptionTrait;
    use PrivatePropertyAccessTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $varDir = __DIR__ . '/../Fixture/app/var';

        if ($filesystem->exists($varDir)) {
            $filesystem->remove($varDir);
        }

        CarbonImmutable::setTestNow();
    }

    protected static function enableSchemaEditorApi(EntityManagerInterface $entityManager): void
    {
        $configuration = $entityManager->getConfiguration();

        // @todo Remove the checks when Doctrine ORM < 3.8 and Doctrine DBAL < 4.5 support is dropped
        if (\method_exists($configuration, 'setUseSchemaEditorApi') && \method_exists(Schema::class, 'edit')) {
            $configuration->setUseSchemaEditorApi(true);
        }
    }

    /**
     * @return object[]
     */
    protected static function getDispatchedEvents(): array
    {
        return \array_column(self::getService(EventDispatcherStub::class)->getDispatchedEvents(), 'event');
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function getManagerRegistry(): ManagerRegistry
    {
        /** @var \Doctrine\Persistence\ManagerRegistry $managerRegistry */
        $managerRegistry = self::getService(ManagerRegistry::class);

        return $managerRegistry;
    }

    protected static function initDatabase(): void
    {
        $entityManager = self::getEntityManager();

        // @todo Remove when Doctrine DBAL 3 support is dropped
        if (\version_compare((string) InstalledVersions::getVersion('doctrine/dbal'), '4.0.0', '<')) {
            $entityManager->getConnection()
                ->setNestTransactionsWithSavepoints(true);
        }

        self::enableSchemaEditorApi($entityManager);

        $metaData = $entityManager->getMetadataFactory()
            ->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->updateSchema($metaData);
    }

    /**
     * @deprecated Remove when Doctrine DBAL 3 support is dropped.
     */
    protected static function makeSqlitePlatform(): AbstractPlatform
    {
        if (\class_exists('Doctrine\\DBAL\\Platforms\\SQLitePlatform')) {
            $sqlitePlatformClass = 'Doctrine\\DBAL\\Platforms\\SQLitePlatform';

            return new $sqlitePlatformClass();
        }

        $sqlitePlatformClass = 'Doctrine\\DBAL\\Platforms\\SqlitePlatform';

        return new $sqlitePlatformClass();
    }
}
