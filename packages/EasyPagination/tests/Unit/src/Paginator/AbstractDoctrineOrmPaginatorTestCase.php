<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Paginator;

use Composer\InstalledVersions;
use Doctrine\DBAL\Configuration as DbalConfiguration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeRegistry;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Tools\SchemaTool;
use EonX\EasyPagination\Tests\Stub\Entity\ChildItem;
use EonX\EasyPagination\Tests\Stub\Entity\Item;
use EonX\EasyPagination\Tests\Stub\Enum\Status;
use EonX\EasyPagination\Tests\Stub\Type\SqliteStringUuidType;
use EonX\EasyPagination\Tests\Unit\AbstractUnitTestCase;

abstract class AbstractDoctrineOrmPaginatorTestCase extends AbstractUnitTestCase
{
    private ?EntityManagerInterface $manager = null;

    protected static function addChildItemToTable(EntityManagerInterface $manager, string $title, Item $item): void
    {
        $childItem = new ChildItem();
        $childItem->setTitle($title);
        $childItem->setItem($item);

        $manager->persist($childItem);
        $manager->flush();
    }

    protected static function addItemToTable(
        EntityManagerInterface $manager,
        string $title,
        ?Status $status = null,
    ): Item {
        $item = new Item();
        $item->setTitle($title);
        $item->setStatus($status);

        $manager->persist($item);
        $manager->flush();

        return $item;
    }

    protected static function createItemsTable(EntityManagerInterface $manager): void
    {
        self::createEntityTable($manager, Item::class);
    }

    protected static function createParentsTable(EntityManagerInterface $manager): void
    {
        self::createEntityTable($manager, ChildItem::class);
    }

    protected function getEntityManager(?Driver $driver = null): EntityManagerInterface
    {
        if ($this->manager !== null) {
            return $this->manager;
        }

        $dbalConfig = self::createDbalConfiguration();
        $connection = $driver !== null
            ? new Connection([], $driver, $dbalConfig)
            : DriverManager::getConnection([
                'driver' => 'pdo_sqlite',
                'memory' => true,
            ], $dbalConfig);

        $config = new Configuration();
        $config->setMetadataDriverImpl(new AttributeDriver([]));
        self::configureProxies($config);

        // @todo Remove the checks when Doctrine ORM < 3.8 and Doctrine DBAL < 4.5 support is dropped
        if (\method_exists($config, 'setUseSchemaEditorApi') && \method_exists(Schema::class, 'edit')) {
            $config->setUseSchemaEditorApi(true);
        }

        $this->manager = new EntityManager($connection, $config);

        return $this->manager;
    }

    /**
     * @todo Keep only enableNativeLazyObjects(true) when Doctrine ORM 2.x support is dropped
     */
    private static function configureProxies(Configuration $config): void
    {
        if (\method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);

            return;
        }

        $config->setProxyDir(__DIR__);
        $config->setProxyNamespace('EasyPagination\Tests\Proxy');
    }

    /**
     * @todo Remove the static type registration when Doctrine ORM < 3.8 and Doctrine DBAL < 4.6 support is dropped
     */
    private static function createDbalConfiguration(): DbalConfiguration
    {
        $dbalConfig = new DbalConfiguration();

        if (
            \method_exists($dbalConfig, 'setTypeProvider')
            && \version_compare((string) InstalledVersions::getVersion('doctrine/orm'), '3.8.0', '>=')
        ) {
            $dbalConfig->setTypeProvider(new TypeRegistry([
                SqliteStringUuidType::NAME => new SqliteStringUuidType(),
            ]));

            return $dbalConfig;
        }

        if (Type::hasType(SqliteStringUuidType::NAME) === false) {
            Type::addType(SqliteStringUuidType::NAME, SqliteStringUuidType::class);
        }

        return $dbalConfig;
    }

    private static function createEntityTable(EntityManagerInterface $manager, string $entity): void
    {
        $schemaTool = new SchemaTool($manager);
        $schemaTool->createSchema([$manager->getClassMetadata($entity)]);
    }
}
