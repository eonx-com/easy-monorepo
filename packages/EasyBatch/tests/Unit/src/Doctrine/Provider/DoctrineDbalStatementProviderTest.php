<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Doctrine\Provider;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Table;
use EonX\EasyBatch\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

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

    public function testExtendTablesCallbacksReceiveTables(): void
    {
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
        $extendedTables = [];
        $provider = new DoctrineDbalStatementProvider($connection, 'custom_batches', 'custom_batch_items');
        $provider
            ->extendBatchesTable(static function (Table $table) use (&$extendedTables): void {
                $extendedTables['batches'] = $table;
            })
            ->extendBatchItemsTable(static function (Table $table) use (&$extendedTables): void {
                $extendedTables['batchItems'] = $table;
            });

        $statements = $provider->migrateStatements();

        self::assertSame(['batches', 'batchItems'], \array_keys($extendedTables));
        self::assertNotSame($extendedTables['batches'], $extendedTables['batchItems']);
        self::assertCount(3, $statements);
        self::assertStringStartsWith('CREATE TABLE custom_batches (', $statements[0]);
        self::assertStringStartsWith('CREATE TABLE custom_batch_items (', $statements[1]);
        self::assertSame(
            'CREATE INDEX srch_depends_on ON custom_batch_items (batch_id, depends_on_name, status, created_at)',
            $statements[2]
        );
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
}
