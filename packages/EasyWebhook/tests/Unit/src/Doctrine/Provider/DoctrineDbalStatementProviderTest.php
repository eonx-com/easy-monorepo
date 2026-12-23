<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Doctrine\Provider;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Exception\InvalidTableName;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use EonX\EasyWebhook\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class DoctrineDbalStatementProviderTest extends AbstractUnitTestCase
{
    public function testMigrateStatements(): void
    {
        $provider = new DoctrineDbalStatementProvider(self::createConnection());

        $result = $provider->migrateStatements();

        self::assertCount(3, $result);
        self::assertStringStartsWith('CREATE TABLE easy_webhooks (id CHAR(36) NOT NULL', $result[0]);
        self::assertStringContainsString(
            ', class VARCHAR(191) NOT NULL, method VARCHAR(10) NOT NULL, url VARCHAR(191) NOT NULL, '
            . 'status VARCHAR(50) NOT NULL, event VARCHAR(191) DEFAULT NULL, http_options CLOB DEFAULT NULL, '
            . 'current_attempt INTEGER DEFAULT 0 NOT NULL, max_attempt INTEGER DEFAULT 1 NOT NULL, '
            . 'send_after DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, '
            . 'PRIMARY KEY',
            $result[0]
        );
        self::assertSame('CREATE INDEX send_after_idx ON easy_webhooks (status, send_after)', $result[1]);
        self::assertStringStartsWith('CREATE TABLE easy_webhook_results (id CHAR(36) NOT NULL', $result[2]);
        self::assertStringContainsString(
            ', method VARCHAR(10) NOT NULL, url VARCHAR',
            $result[2]
        );
        self::assertStringContainsString(
            ' NOT NULL, http_options CLOB DEFAULT NULL, response CLOB DEFAULT NULL, throwable CLOB DEFAULT NULL, '
            . 'webhook_class VARCHAR(191) NOT NULL, webhook_id CHAR(36) NOT NULL',
            $result[2]
        );
        self::assertStringContainsString(
            ', created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, PRIMARY KEY',
            $result[2]
        );
    }

    public function testMigrateStatementsThrowsExceptionForEmptyTableName(): void
    {
        $provider = new DoctrineDbalStatementProvider(self::createConnection(), '');

        $this->expectException(InvalidTableName::class);

        $provider->migrateStatements();
    }

    /**
     * @todo Remove this test when Doctrine DBAL 4 support is dropped
     */
    #[IgnoreDeprecations('Doctrine\\\\DBAL\\\\Schema\\\\Table::addColumn is deprecated')]
    public function testMigrateStatementsWithExtendCallablesChangingTableInPlace(): void
    {
        $provider = new DoctrineDbalStatementProvider(self::createConnection(), 'webhooks', 'webhook_results')
            ->extendWebhooksTable(static function (Table $table): void {
                $table->addColumn('tenant', Types::STRING, [
                    'length' => 20,
                ]);
            })
            ->extendWebhookResultsTable(static function (Table $table): void {
                $table->addColumn('source', Types::STRING, [
                    'length' => 20,
                ]);
            });

        $result = $provider->migrateStatements();

        self::assertCount(3, $result);
        self::assertStringStartsWith('CREATE TABLE webhooks (', $result[0]);
        self::assertStringContainsString(', tenant VARCHAR(20) NOT NULL, PRIMARY KEY', $result[0]);
        self::assertStringStartsWith('CREATE TABLE webhook_results (', $result[2]);
        self::assertStringContainsString(', source VARCHAR(20) NOT NULL, PRIMARY KEY', $result[2]);
    }

    public function testMigrateStatementsWithExtendCallablesReturningNewTable(): void
    {
        $provider = new DoctrineDbalStatementProvider(self::createConnection(), 'webhooks', 'webhook_results')
            ->extendWebhooksTable(static fn(Table $table): Table => self::addStringColumn($table, 'tenant'))
            ->extendWebhookResultsTable(static fn(Table $table): Table => self::addStringColumn($table, 'source'));

        $result = $provider->migrateStatements();

        self::assertCount(3, $result);
        self::assertStringStartsWith('CREATE TABLE webhooks (', $result[0]);
        self::assertStringContainsString(', tenant VARCHAR(20) NOT NULL, PRIMARY KEY', $result[0]);
        self::assertSame('CREATE INDEX send_after_idx ON webhooks (status, send_after)', $result[1]);
        self::assertStringStartsWith('CREATE TABLE webhook_results (', $result[2]);
        self::assertStringContainsString(', source VARCHAR(20) NOT NULL, PRIMARY KEY', $result[2]);
    }

    /**
     * @todo Remove this test when Doctrine DBAL 4 support is dropped
     */
    #[IgnoreDeprecations(
        'Using unqualified names to create or reference objects in a schema that uses qualified names'
    )]
    public function testMigrateStatementsWithQualifiedAndUnqualifiedTableNames(): void
    {
        $provider = new DoctrineDbalStatementProvider(
            DriverManager::getConnection([
                'driver' => 'pdo_pgsql',
                'serverVersion' => '16.0',
            ]),
            'tenant.webhooks'
        );

        $result = $provider->migrateStatements();

        self::assertStringContainsString('CREATE TABLE tenant.webhooks (', \implode("\n", $result));
        self::assertStringContainsString('CREATE TABLE easy_webhook_results (', \implode("\n", $result));
    }

    /**
     * @todo Remove this test when Doctrine DBAL < 4.5 support is dropped
     */
    #[IgnoreDeprecations(
        'Doctrine\\\\DBAL\\\\(Schema\\\\Table::(addColumn|setPrimaryKey\(\))|Types\\\\DateTimeType" type) is deprecated'
    )]
    #[RunInSeparateProcess]
    public function testMigrateStatementsWithoutSchemaEditor(): void
    {
        self::hideClass('Doctrine\\DBAL\\Schema\\SchemaEditor');
        $provider = new DoctrineDbalStatementProvider(self::createConnection());

        $result = $provider->migrateStatements();

        self::assertCount(3, $result);
        self::assertStringStartsWith('CREATE TABLE easy_webhooks (id CHAR(36) NOT NULL', $result[0]);
        self::assertStringContainsString(
            ', class VARCHAR(191) NOT NULL, method VARCHAR(10) NOT NULL, url VARCHAR(191) NOT NULL, '
            . 'status VARCHAR(50) NOT NULL, event VARCHAR(191) DEFAULT NULL, http_options CLOB DEFAULT NULL, '
            . 'current_attempt INTEGER DEFAULT 0 NOT NULL, max_attempt INTEGER DEFAULT 1 NOT NULL, '
            . 'send_after DATETIME DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, '
            . 'PRIMARY KEY',
            $result[0]
        );
        self::assertSame('CREATE INDEX send_after_idx ON easy_webhooks (status, send_after)', $result[1]);
        self::assertStringStartsWith('CREATE TABLE easy_webhook_results (id CHAR(36) NOT NULL', $result[2]);
    }

    public function testRollbackStatements(): void
    {
        $provider = new DoctrineDbalStatementProvider(self::createConnection(), 'webhooks', 'webhook_results');

        $result = $provider->rollbackStatements();

        self::assertSame(['DROP TABLE webhook_results;', 'DROP TABLE webhooks;'], $result);
    }

    /**
     * @param non-empty-string $name
     */
    private static function addStringColumn(Table $table, string $name): Table
    {
        // @todo Remove this compatibility layer when Doctrine DBAL < 4.5 support is dropped
        if (\class_exists('Doctrine\\DBAL\\Schema\\SchemaEditor') === false) {
            $table->addColumn($name, Types::STRING, [
                'length' => 20,
            ]);

            return $table;
        }

        return $table->edit()
            ->addColumn(
                Column::editor()
                    ->setUnquotedName($name)
                    ->setTypeName(Types::STRING)
                    ->setLength(20)
                    ->create()
            )
            ->create();
    }

    private static function createConnection(): Connection
    {
        return DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
        ]);
    }
}
