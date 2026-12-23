<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Unit;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\SchemaTool;
use EonX\EasyEncryption\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

abstract class AbstractSymfonyTestCase extends KernelTestCase
{
    use ContainerServiceTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        $filesystem = new Filesystem();
        $filesystem->remove(__DIR__ . '/../Fixture/app/var');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->setAppSecret('f42a3968db6a957300c4f0c46a341c80');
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

        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
    }

    protected function setAppSecret(string $secret): void
    {
        \putenv(\sprintf('APP_SECRET=%s', $secret));
    }
}
