<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use Composer\InstalledVersions;
use Doctrine\ORM\Tools\SchemaTool;
use EonX\EasyRepository\Repository\DatabaseRepositoryInterface;
use EonX\EasyRepository\Tests\Stub\Entity\Item;
use EonX\EasyRepository\Tests\Unit\AbstractUnitTestCase;

abstract class AbstractDoctrineOrmTestCase extends AbstractUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $manager = self::getEntityManager();

        // @todo Remove the checks when Doctrine ORM < 3.8 and Doctrine DBAL < 4.5 support is dropped
        if (self::isPackageAtLeast('doctrine/orm', '3.8.0') && self::isPackageAtLeast('doctrine/dbal', '4.5.0')) {
            $manager->getConfiguration()
                ->setUseSchemaEditorApi(true);
        }

        new SchemaTool($manager)
            ->createSchema([$manager->getClassMetadata(Item::class)]);
    }

    /**
     * @return class-string<\EonX\EasyRepository\Repository\DatabaseRepositoryInterface>
     */
    abstract protected static function getRepositoryClass(): string;

    protected function getRepository(): DatabaseRepositoryInterface
    {
        return self::getService(static::getRepositoryClass());
    }

    /**
     * @return \EonX\EasyRepository\Tests\Stub\Entity\Item[]
     */
    protected function storeItems(string ...$titles): array
    {
        $items = \array_map(static fn(string $title): Item => new Item($title), $titles);

        foreach ($items as $item) {
            self::getEntityManager()
                ->persist($item);
        }

        self::getEntityManager()
            ->flush();

        return $items;
    }

    private static function isPackageAtLeast(string $package, string $version): bool
    {
        return \version_compare((string) InstalledVersions::getVersion($package), $version, '>=');
    }
}
