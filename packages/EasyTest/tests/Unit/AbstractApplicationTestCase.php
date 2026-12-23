<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\SchemaTool;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use EonX\EasyTest\Tests\Fixture\App\Kernel\ApplicationKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;

    public static function tearDownAfterClass(): void
    {
        $filesystem = new Filesystem();
        $filesystem->remove(__DIR__ . '/../Fixture/app/var');

        parent::tearDownAfterClass();
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function initDatabase(): void
    {
        $entityManager = self::getEntityManager();
        $configuration = $entityManager->getConfiguration();

        // @todo Remove the checks when Doctrine ORM < 3.8 and Doctrine DBAL < 4.5 support is dropped
        if (\method_exists($configuration, 'setUseSchemaEditorApi') && \method_exists(Schema::class, 'edit')) {
            $configuration->setUseSchemaEditorApi(true);
        }

        new SchemaTool($entityManager)
            ->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }
}
