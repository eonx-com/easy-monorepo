<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Doctrine\Provider;

use Composer\Autoload\ClassLoader;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\TypeRegistry;
use EonX\EasyBatch\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyBatch\Doctrine\Type\DateTimeWithMicroSecondsType;
use EonX\EasyBatch\Tests\Stub\TypeProvider\GlobalFallbackTypeProviderStub;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\Filesystem\Filesystem;

final class DoctrineDbalStatementProviderTest extends AbstractUnitTestCase
{
    /**
     * @see testMigrateStatements
     */
    public static function provideMigrateStatementsData(): iterable
    {
        yield 'SQLite' => [
            'params' => [
                'driver' => 'pdo_sqlite',
                'memory' => true,
            ],
            'expectedStatements' => [
                'CREATE TABLE easy_batches (cancelled INTEGER NOT NULL, failed INTEGER NOT NULL, '
                . 'succeeded INTEGER NOT NULL, processed INTEGER NOT NULL, total INTEGER NOT NULL, '
                . 'parent_batch_item_id CHAR(36) DEFAULT NULL, id CHAR(36) NOT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata CLOB DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INTEGER NOT NULL, throwable CLOB DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at DATETIME DEFAULT NULL, started_at DATETIME DEFAULT NULL, '
                . 'finished_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, '
                . 'PRIMARY KEY (id))',
                'CREATE TABLE easy_batch_items (batch_id CHAR(36) NOT NULL, attempts INTEGER NOT NULL, '
                . 'max_attempts INTEGER NOT NULL, encrypted INTEGER NOT NULL, message CLOB DEFAULT NULL, '
                . 'depends_on_name VARCHAR(191) DEFAULT NULL, id CHAR(36) NOT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata CLOB DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INTEGER NOT NULL, throwable CLOB DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at DATETIME DEFAULT NULL, started_at DATETIME DEFAULT NULL, '
                . 'finished_at DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, '
                . 'PRIMARY KEY (id))',
                'CREATE INDEX srch_depends_on ON easy_batch_items (batch_id, depends_on_name, status, created_at)',
            ],
            'expectedDbal3Statements' => [
                'CREATE TABLE easy_batches (id CHAR(36) NOT NULL --(DC2Type:guid)' . "\n" . ', '
                . 'cancelled INTEGER NOT NULL, '
                . 'failed INTEGER NOT NULL, succeeded INTEGER NOT NULL, processed INTEGER NOT NULL, '
                . 'total INTEGER NOT NULL, parent_batch_item_id CHAR(36) DEFAULT NULL --(DC2Type:guid)' . "\n" . ', '
                . 'class VARCHAR(191) NOT NULL, metadata CLOB DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, '
                . 'status VARCHAR(50) NOT NULL, requires_approval INTEGER NOT NULL, throwable CLOB DEFAULT NULL, '
                . 'type VARCHAR(191) DEFAULT NULL, cancelled_at DATETIME DEFAULT NULL, '
                . 'started_at DATETIME DEFAULT NULL, finished_at DATETIME DEFAULT NULL, '
                . 'created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id))',
                'CREATE TABLE easy_batch_items (id CHAR(36) NOT NULL --(DC2Type:guid)' . "\n" . ', '
                . 'batch_id CHAR(36) NOT NULL --(DC2Type:guid)' . "\n" . ', attempts INTEGER NOT NULL, '
                . 'max_attempts INTEGER NOT NULL, encrypted INTEGER NOT NULL, message CLOB DEFAULT NULL, '
                . 'depends_on_name VARCHAR(191) DEFAULT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata CLOB DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INTEGER NOT NULL, throwable CLOB DEFAULT NULL, '
                . 'type VARCHAR(191) DEFAULT NULL, cancelled_at DATETIME DEFAULT NULL, '
                . 'started_at DATETIME DEFAULT NULL, finished_at DATETIME DEFAULT NULL, '
                . 'created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY(id))',
                'CREATE INDEX srch_depends_on ON easy_batch_items (batch_id, depends_on_name, status, '
                . 'created_at)',
            ],
        ];

        yield 'MySQL' => [
            'params' => [
                'driver' => 'pdo_mysql',
                'serverVersion' => '8.4.0',
            ],
            'expectedStatements' => [
                'CREATE TABLE easy_batches (cancelled INT NOT NULL, failed INT NOT NULL, succeeded INT NOT NULL, '
                . 'processed INT NOT NULL, total INT NOT NULL, parent_batch_item_id CHAR(36) DEFAULT NULL, '
                . 'id CHAR(36) NOT NULL, class VARCHAR(191) NOT NULL, metadata LONGTEXT DEFAULT NULL, '
                . 'name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, requires_approval INT NOT NULL, '
                . 'throwable LONGTEXT DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at DATETIME(6) DEFAULT NULL, started_at DATETIME(6) DEFAULT NULL, '
                . 'finished_at DATETIME(6) DEFAULT NULL, created_at DATETIME(6) NOT NULL, '
                . 'updated_at DATETIME(6) NOT NULL, PRIMARY KEY (id))',
                'CREATE TABLE easy_batch_items (batch_id CHAR(36) NOT NULL, attempts INT NOT NULL, '
                . 'max_attempts INT NOT NULL, encrypted INT NOT NULL, message LONGTEXT DEFAULT NULL, '
                . 'depends_on_name VARCHAR(191) DEFAULT NULL, id CHAR(36) NOT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata LONGTEXT DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INT NOT NULL, throwable LONGTEXT DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at DATETIME(6) DEFAULT NULL, started_at DATETIME(6) DEFAULT NULL, '
                . 'finished_at DATETIME(6) DEFAULT NULL, created_at DATETIME(6) NOT NULL, '
                . 'updated_at DATETIME(6) NOT NULL, '
                . 'INDEX srch_depends_on (batch_id, depends_on_name, status, created_at), PRIMARY KEY (id))',
            ],
            'expectedDbal3Statements' => [
                "CREATE TABLE easy_batches (id CHAR(36) NOT NULL COMMENT '(DC2Type:guid)', "
                . 'cancelled INT NOT NULL, failed INT NOT NULL, succeeded INT NOT NULL, processed INT NOT NULL, '
                . "total INT NOT NULL, parent_batch_item_id CHAR(36) DEFAULT NULL COMMENT '(DC2Type:guid)', "
                . 'class VARCHAR(191) NOT NULL, metadata LONGTEXT DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, '
                . 'status VARCHAR(50) NOT NULL, requires_approval INT NOT NULL, throwable LONGTEXT DEFAULT NULL, '
                . 'type VARCHAR(191) DEFAULT NULL, cancelled_at DATETIME(6) DEFAULT NULL, '
                . 'started_at DATETIME(6) DEFAULT NULL, finished_at DATETIME(6) DEFAULT NULL, '
                . 'created_at DATETIME(6) NOT NULL, updated_at DATETIME(6) NOT NULL, '
                . 'PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB',
                "CREATE TABLE easy_batch_items (id CHAR(36) NOT NULL COMMENT '(DC2Type:guid)', "
                . "batch_id CHAR(36) NOT NULL COMMENT '(DC2Type:guid)', attempts INT NOT NULL, "
                . 'max_attempts INT NOT NULL, encrypted INT NOT NULL, message LONGTEXT DEFAULT NULL, '
                . 'depends_on_name VARCHAR(191) DEFAULT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata LONGTEXT DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INT NOT NULL, throwable LONGTEXT DEFAULT NULL, '
                . 'type VARCHAR(191) DEFAULT NULL, cancelled_at DATETIME(6) DEFAULT NULL, '
                . 'started_at DATETIME(6) DEFAULT NULL, finished_at DATETIME(6) DEFAULT NULL, '
                . 'created_at DATETIME(6) NOT NULL, updated_at DATETIME(6) NOT NULL, '
                . 'INDEX srch_depends_on (batch_id, depends_on_name, status, created_at), '
                . 'PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE `utf8_unicode_ci` ENGINE = InnoDB',
            ],
        ];

        yield 'PostgreSQL' => [
            'params' => [
                'driver' => 'pdo_pgsql',
                'serverVersion' => '15',
            ],
            'expectedStatements' => [
                'CREATE TABLE easy_batches (cancelled INT NOT NULL, failed INT NOT NULL, succeeded INT NOT NULL, '
                . 'processed INT NOT NULL, total INT NOT NULL, parent_batch_item_id UUID DEFAULT NULL, '
                . 'id UUID NOT NULL, class VARCHAR(191) NOT NULL, metadata TEXT DEFAULT NULL, '
                . 'name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, requires_approval INT NOT NULL, '
                . 'throwable TEXT DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'started_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'finished_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, '
                . 'updated_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))',
                'CREATE TABLE easy_batch_items (batch_id UUID NOT NULL, attempts INT NOT NULL, '
                . 'max_attempts INT NOT NULL, encrypted INT NOT NULL, message TEXT DEFAULT NULL, '
                . 'depends_on_name VARCHAR(191) DEFAULT NULL, id UUID NOT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata TEXT DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INT NOT NULL, throwable TEXT DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'started_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'finished_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, '
                . 'updated_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))',
                'CREATE INDEX srch_depends_on ON easy_batch_items (batch_id, depends_on_name, status, created_at)',
            ],
            'expectedDbal3Statements' => [
                'CREATE TABLE easy_batches (id UUID NOT NULL, cancelled INT NOT NULL, failed INT NOT NULL, '
                . 'succeeded INT NOT NULL, processed INT NOT NULL, total INT NOT NULL, '
                . 'parent_batch_item_id UUID DEFAULT NULL, class VARCHAR(191) NOT NULL, '
                . 'metadata TEXT DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, status VARCHAR(50) NOT NULL, '
                . 'requires_approval INT NOT NULL, throwable TEXT DEFAULT NULL, type VARCHAR(191) DEFAULT NULL, '
                . 'cancelled_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'started_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'finished_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, '
                . 'updated_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))',
                'CREATE TABLE easy_batch_items (id UUID NOT NULL, batch_id UUID NOT NULL, '
                . 'attempts INT NOT NULL, max_attempts INT NOT NULL, encrypted INT NOT NULL, '
                . 'message TEXT DEFAULT NULL, depends_on_name VARCHAR(191) DEFAULT NULL, '
                . 'class VARCHAR(191) NOT NULL, metadata TEXT DEFAULT NULL, name VARCHAR(191) DEFAULT NULL, '
                . 'status VARCHAR(50) NOT NULL, requires_approval INT NOT NULL, throwable TEXT DEFAULT NULL, '
                . 'type VARCHAR(191) DEFAULT NULL, cancelled_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'started_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'finished_at TIMESTAMP(6) WITHOUT TIME ZONE DEFAULT NULL, '
                . 'created_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, '
                . 'updated_at TIMESTAMP(6) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY(id))',
                'CREATE INDEX srch_depends_on ON easy_batch_items (batch_id, depends_on_name, status, '
                . 'created_at)',
            ],
        ];
    }

    #[IgnoreDeprecations]
    public function testExtendTablesCallbacksMutatingTableChangeGeneratedSql(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        $provider = new DoctrineDbalStatementProvider($connection, 'custom_batches', 'custom_batch_items');
        $provider
            ->extendBatchesTable(static function (Table $table): void {
                $table->addColumn('batch_extra', 'integer');
            })
            ->extendBatchItemsTable(static function (Table $table): void {
                $table->addColumn('batch_item_extra', 'integer');
                $table->addIndex(['batch_item_extra'], 'batch_item_extra_idx');
            });

        $statements = $provider->migrateStatements();

        self::assertCount(4, $statements);
        self::assertStringStartsWith('CREATE TABLE custom_batches (', $statements[0]);
        self::assertStringContainsString('batch_extra INTEGER NOT NULL', $statements[0]);
        self::assertStringStartsWith('CREATE TABLE custom_batch_items (', $statements[1]);
        self::assertStringContainsString('batch_item_extra INTEGER NOT NULL', $statements[1]);
        self::assertContains(
            'CREATE INDEX srch_depends_on ON custom_batch_items (batch_id, depends_on_name, status, created_at)',
            $statements
        );
        self::assertContains('CREATE INDEX batch_item_extra_idx ON custom_batch_items (batch_item_extra)', $statements);
    }

    #[RequiresMethod(Table::class, 'edit')]
    public function testExtendTablesCallbacksReturningNewTableChangeGeneratedSql(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        $provider = new DoctrineDbalStatementProvider($connection, 'custom_batches', 'custom_batch_items');
        $provider
            ->extendBatchesTable(static fn(Table $table): Table => $table->edit()
                ->addColumn(
                    Column::editor()
                        ->setUnquotedName('batch_extra')
                        ->setTypeName('integer')
                        ->create()
                )
                ->create())
            ->extendBatchItemsTable(static fn(Table $table): Table => $table->edit()
                ->addColumn(
                    Column::editor()
                        ->setUnquotedName('batch_item_extra')
                        ->setTypeName('integer')
                        ->create()
                )
                ->addIndex(
                    Index::editor()
                        ->setUnquotedName('batch_item_extra_idx')
                        ->setUnquotedColumnNames('batch_item_extra')
                        ->create()
                )
                ->create());

        $statements = $provider->migrateStatements();

        self::assertCount(4, $statements);
        self::assertStringStartsWith('CREATE TABLE custom_batches (', $statements[0]);
        self::assertStringContainsString('batch_extra INTEGER NOT NULL', $statements[0]);
        self::assertStringStartsWith('CREATE TABLE custom_batch_items (', $statements[1]);
        self::assertStringContainsString('batch_item_extra INTEGER NOT NULL', $statements[1]);
        self::assertContains(
            'CREATE INDEX srch_depends_on ON custom_batch_items (batch_id, depends_on_name, status, created_at)',
            $statements
        );
        self::assertContains('CREATE INDEX batch_item_extra_idx ON custom_batch_items (batch_item_extra)', $statements);
    }

    /**
     * @param array<string, bool|string> $params
     * @param string[] $expectedStatements
     * @param string[] $expectedDbal3Statements
     */
    #[DataProvider('provideMigrateStatementsData')]
    public function testMigrateStatements(
        array $params,
        array $expectedStatements,
        array $expectedDbal3Statements,
    ): void {
        /** @phpstan-ignore argument.type */
        $connection = DriverManager::getConnection($params);
        $provider = new DoctrineDbalStatementProvider($connection);

        $statements = $provider->migrateStatements();

        // @todo Remove the DBAL 3 expectations when Doctrine DBAL 3 support is dropped
        self::assertSame(
            \method_exists(Table::class, 'editor') ? $expectedStatements : $expectedDbal3Statements,
            $statements
        );
    }

    #[RequiresMethod(Configuration::class, 'setTypeProvider')]
    #[RunInSeparateProcess]
    public function testMigrateStatementsSucceedsWithConnectionTypeRegistry(): void
    {
        $typeRegistry = new TypeRegistry();
        $configuration = new Configuration();
        $configuration->setTypeProvider($typeRegistry);
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_mysql',
            'serverVersion' => '8.4.0',
        ], $configuration);
        $globalTypeProvider = new Configuration()
            ->getTypeProvider();
        $provider = new DoctrineDbalStatementProvider($connection);

        $statements = $provider->migrateStatements();

        self::assertSame(
            $typeRegistry->get(DateTimeWithMicroSecondsType::NAME),
            $globalTypeProvider->get(DateTimeWithMicroSecondsType::NAME)
        );
        self::assertStringContainsString('created_at DATETIME(6) NOT NULL', $statements[0]);
    }

    #[RequiresMethod(Table::class, 'editor')]
    public function testMigrateStatementsSucceedsWithSchemaQualifiedTableNames(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_pgsql',
            'serverVersion' => '15',
        ]);
        $provider = new DoctrineDbalStatementProvider($connection, 'batch.easy_batches', 'batch.easy_batch_items');

        $statements = $provider->migrateStatements();

        self::assertCount(4, $statements);
        self::assertSame('CREATE SCHEMA batch', $statements[0]);
        self::assertStringStartsWith('CREATE TABLE batch.easy_batches (', $statements[1]);
        self::assertStringStartsWith('CREATE TABLE batch.easy_batch_items (', $statements[2]);
        self::assertSame(
            'CREATE INDEX srch_depends_on ON batch.easy_batch_items (batch_id, depends_on_name, status, created_at)',
            $statements[3]
        );
    }

    #[RequiresMethod(Configuration::class, 'setTypeProvider')]
    #[RunInSeparateProcess]
    public function testMigrateStatementsSucceedsWithTypeProviderFallingBackToGlobalRegistry(): void
    {
        $configuration = new Configuration();
        $configuration->setTypeProvider(new GlobalFallbackTypeProviderStub());
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_mysql',
            'serverVersion' => '8.4.0',
        ], $configuration);
        $provider = new DoctrineDbalStatementProvider($connection);

        $statements = $provider->migrateStatements();

        self::assertTrue($configuration->getTypeProvider()->has(DateTimeWithMicroSecondsType::NAME));
        self::assertStringContainsString('created_at DATETIME(6) NOT NULL', $statements[0]);
    }

    /**
     * @todo Remove when Doctrine DBAL < 4.6 support is dropped
     */
    #[IgnoreDeprecations(
        '^(Doctrine\\\\DBAL\\\\(Types\\\\Type::hasType|Schema\\\\(Table::addColumn|AbstractAsset::getName'
        . '|Index::hasFlag|Column::setNotnull)) is deprecated|Declaring an index as primary is deprecated)'
    )]
    #[RunInSeparateProcess]
    public function testMigrateStatementsSucceedsWithoutTableEditorAndTypeProvider(): void
    {
        self::loadClassWithReplacedCode(
            Table::class,
            ['public static function editor(' => 'public static function removedEditor(']
        );
        self::loadClassWithReplacedCode(Configuration::class, [
            'public function getTypeProvider(' => 'public function __call(string $name, array $arguments): mixed
            {
                return $this->removedGetTypeProvider();
            }

            private function removedGetTypeProvider(',
        ]);
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        $provider = new DoctrineDbalStatementProvider($connection);

        foreach ($provider->migrateStatements() as $statement) {
            $connection->executeStatement($statement);
        }

        $columns = $connection->fetchAllAssociativeIndexed(
            'SELECT name, type, "notnull" AS required, pk FROM pragma_table_info(\'easy_batch_items\')'
        );
        self::assertCount(19, $columns);
        self::assertSame(['type' => 'CHAR(36)', 'required' => 1, 'pk' => 1], $columns['id']);
        self::assertSame(['type' => 'VARCHAR(191)', 'required' => 0, 'pk' => 0], $columns['depends_on_name']);
        self::assertSame(['type' => 'DATETIME', 'required' => 1, 'pk' => 0], $columns['created_at']);
        self::assertSame(
            ['batch_id', 'depends_on_name', 'status', 'created_at'],
            $connection->fetchFirstColumn("SELECT name FROM pragma_index_info('srch_depends_on')")
        );
        self::assertSame(
            19,
            $connection->fetchOne("SELECT COUNT(*) FROM pragma_table_info('easy_batches')")
        );
    }

    #[RequiresMethod(Table::class, 'editor')]
    public function testMigrateStatementsThrowsExceptionOnEmptyTableName(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        $provider = new DoctrineDbalStatementProvider($connection, '');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Table name must not be empty.');

        $provider->migrateStatements();
    }

    /**
     * @param class-string $class
     * @param array<string, string> $replacements
     */
    private static function loadClassWithReplacedCode(string $class, array $replacements): void
    {
        $filesystem = new Filesystem();
        $sourceFile = null;
        foreach (\spl_autoload_functions() as $autoloader) {
            if (\is_array($autoloader) && $autoloader[0] instanceof ClassLoader) {
                $sourceFile = $autoloader[0]->findFile($class);
            }
        }
        $file = $filesystem->tempnam(\sys_get_temp_dir(), 'easy_batch_');
        $filesystem->dumpFile($file, \strtr($filesystem->readFile((string) $sourceFile), $replacements));

        require $file;

        $filesystem->remove($file);
    }
}
