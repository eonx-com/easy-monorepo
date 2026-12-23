<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Common\Listener;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\Driver\AttributeDriver;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\ORM\Tools\ToolEvents;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyDoctrine\Common\Listener\OrmSessionHandlerSchemaListener;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Tag;
use EonX\EasyDoctrine\Tests\Fixture\App\Inheritance\Entity\Vehicle;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PDO;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\PdoSessionHandler;

final class OrmSessionHandlerSchemaListenerTest extends AbstractUnitTestCase
{
    private const string ENVIRONMENT = 'orm_session_handler';

    private const array SESSION_HANDLER_OPTIONS = [
        'db_data_col' => 'app_session_data',
        'db_id_col' => 'app_session_id',
        'db_lifetime_col' => 'app_session_lifetime',
        'db_table' => 'app_sessions',
        'db_time_col' => 'app_session_time',
    ];

    private const string SESSION_TABLE = 'app_sessions';

    public function testItAddsSessionTableAsPdoSessionHandlerDefinesIt(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        $platform = $entityManager->getConnection()
            ->getDatabasePlatform();
        $pdoSessionHandler = new PdoSessionHandler(
            self::getNativePdo($entityManager),
            self::SESSION_HANDLER_OPTIONS
        );
        $expectedSchema = new Schema();
        $expectedSchema = $pdoSessionHandler->configureSchema($expectedSchema);

        $schema = self::getSchemaFromMetadata($entityManager);

        self::assertTrue($schema->hasTable(self::SESSION_TABLE));
        self::assertSame(
            $platform->getCreateTableSQL($expectedSchema->getTable(self::SESSION_TABLE)),
            $platform->getCreateTableSQL($schema->getTable(self::SESSION_TABLE))
        );
    }

    public function testItAddsSessionTableWhenAnotherListenerRemovesEntityTable(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        $eventManager = $entityManager->getEventManager();
        /** @var \EonX\EasyDoctrine\Common\Listener\OrmSessionHandlerSchemaListener $listener */
        $listener = self::getService(OrmSessionHandlerSchemaListener::class);
        $eventManager->getListeners(ToolEvents::postGenerateSchema);
        $eventManager->removeEventListener([ToolEvents::postGenerateSchema], $listener);
        $eventManager->addEventListener([ToolEvents::postGenerateSchema], new class {
            public function postGenerateSchema(GenerateSchemaEventArgs $event): void
            {
                $schema = $event->getSchema();

                // @todo Use the schema editor unconditionally when doctrine/orm < 3.6.8 and doctrine/dbal < 4.5 support is dropped
                if (\method_exists($schema, 'edit') && \method_exists($event, 'setSchema')) {
                    $event->setSchema($schema->edit()
                        ->dropTable($schema->getTable('tag')->getObjectName())
                        ->create());

                    return;
                }

                $schema->dropTable('tag');
            }
        });
        $eventManager->addEventListener([ToolEvents::postGenerateSchema], $listener);

        $schema = self::getSchemaFromMetadata($entityManager);

        self::assertFalse($schema->hasTable('tag'));
        self::assertTrue($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItAddsSessionTableWhenMappingDriverHasNoPaths(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        $entityManager->getConfiguration()
            ->setMetadataDriverImpl(new AttributeDriver([]));
        self::enableSchemaEditorApi($entityManager);

        $schema = new SchemaTool($entityManager)
            ->getSchemaFromMetadata([]);

        self::assertTrue($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItAddsSessionTableWhenSchemaHasSingleTableInheritance(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);

        $schema = self::getSchemaFromMetadata(self::getEntityManager());

        self::assertTrue($schema->hasTable('vehicle'));
        self::assertTrue($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItAddsSessionTableWhenSchemaIgnoresSomeEntities(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        $entityManager->getConfiguration()
            ->setSchemaIgnoreClasses([Tag::class]);

        $schema = self::getSchemaFromMetadata($entityManager);

        self::assertFalse($schema->hasTable('tag'));
        self::assertTrue($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItAddsSessionTableWithoutWritingToDatabaseWhenSessionHandlerUsesSameConnection(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        self::makeConnectionReadOnly($entityManager);

        $schema = self::getSchemaFromMetadata($entityManager);

        self::assertTrue($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItDoesNotAddSessionTableWhenOnlyRootEntityOfInheritanceIsMissing(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        self::enableSchemaEditorApi($entityManager);
        $metadata = \array_filter(
            $entityManager->getMetadataFactory()
                ->getAllMetadata(),
            static fn(ClassMetadata $classMetadata): bool => $classMetadata->getName() !== Vehicle::class
        );

        $schema = new SchemaTool($entityManager)
            ->getSchemaFromMetadata(\array_values($metadata));

        self::assertTrue($schema->hasTable('category'));
        self::assertFalse($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItDoesNotAddSessionTableWhenSchemaFilterExcludesIt(): void
    {
        self::bootKernel(['environment' => 'orm_session_handler_schema_filter']);
        $entityManager = self::getEntityManager();
        self::makeConnectionReadOnly($entityManager);

        $schema = self::getSchemaFromMetadata($entityManager);

        self::assertFalse($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItDoesNotAddSessionTableWhenSchemaIsForSomeEntitiesOnly(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        self::enableSchemaEditorApi($entityManager);
        $schemaTool = new SchemaTool($entityManager);
        $allMetadata = $entityManager->getMetadataFactory()
            ->getAllMetadata();
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($allMetadata);

        $statements = $schemaTool->getDropSchemaSQL([$allMetadata[0]]);

        self::assertNotSame([], $statements);
        self::assertSame(
            [],
            \array_values(\array_filter(
                $statements,
                static fn(string $sql): bool => \str_contains($sql, self::SESSION_TABLE)
            ))
        );
    }

    public function testItDoesNotAddSessionTableWhenSessionHandlerIsNotOrmSessionHandler(): void
    {
        self::bootKernel(['environment' => 'native_session_handler']);

        $schema = self::getSchemaFromMetadata(self::getEntityManager());

        self::assertFalse($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItDoesNotAddSessionTableWhenSessionTableIsInAnotherDatabase(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        /** @var \Doctrine\Persistence\ManagerRegistry $managerRegistry */
        $managerRegistry = self::getService(ManagerRegistry::class);
        /** @var \Doctrine\ORM\EntityManagerInterface $otherEntityManager */
        $otherEntityManager = $managerRegistry->getManager('other');

        $schema = self::getSchemaFromMetadata($otherEntityManager);

        self::assertFalse($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItDoesNotAddSessionTableWhenSessionsAreDisabled(): void
    {
        self::bootKernel();

        $schema = self::getSchemaFromMetadata(self::getEntityManager());

        self::assertFalse($schema->hasTable(self::SESSION_TABLE));
    }

    public function testItDoesNotDropExistingSessionTableOnSchemaUpdate(): void
    {
        self::bootKernel(['environment' => self::ENVIRONMENT]);
        $entityManager = self::getEntityManager();
        self::enableSchemaEditorApi($entityManager);
        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropDatabase();
        new PdoSessionHandler(self::getNativePdo($entityManager), self::SESSION_HANDLER_OPTIONS)
            ->createTable();

        $statements = $schemaTool->getUpdateSchemaSql(
            $entityManager->getMetadataFactory()
                ->getAllMetadata()
        );

        self::assertSame(
            [],
            \array_values(\array_filter(
                $statements,
                static fn(string $sql): bool => \str_contains($sql, self::SESSION_TABLE)
            ))
        );
    }

    public function testItDoesNotWriteToAnotherDatabaseWhenSchemaFilterExcludesSessionTable(): void
    {
        self::bootKernel(['environment' => 'orm_session_handler_schema_filter']);
        /** @var \Doctrine\Persistence\ManagerRegistry $managerRegistry */
        $managerRegistry = self::getService(ManagerRegistry::class);
        /** @var \Doctrine\ORM\EntityManagerInterface $otherEntityManager */
        $otherEntityManager = $managerRegistry->getManager('other');
        self::makeConnectionReadOnly($otherEntityManager);

        $schema = self::getSchemaFromMetadata($otherEntityManager);

        self::assertFalse($schema->hasTable(self::SESSION_TABLE));
    }

    private static function getNativePdo(EntityManagerInterface $entityManager): PDO
    {
        $nativeConnection = $entityManager->getConnection()
            ->getNativeConnection();
        self::assertInstanceOf(PDO::class, $nativeConnection);

        return $nativeConnection;
    }

    private static function getSchemaFromMetadata(EntityManagerInterface $entityManager): Schema
    {
        self::enableSchemaEditorApi($entityManager);
        $schemaTool = new SchemaTool($entityManager);

        return $schemaTool->getSchemaFromMetadata(
            $entityManager->getMetadataFactory()
                ->getAllMetadata()
        );
    }

    private static function makeConnectionReadOnly(EntityManagerInterface $entityManager): void
    {
        $entityManager->getConnection()
            ->executeStatement('PRAGMA query_only = ON');
    }
}
