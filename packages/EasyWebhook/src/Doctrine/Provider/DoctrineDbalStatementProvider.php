<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Doctrine\Provider;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Exception\InvalidTableName;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Types;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalResultStore;
use EonX\EasyWebhook\Doctrine\Store\DoctrineDbalStore;

final class DoctrineDbalStatementProvider
{
    private const array WEBHOOKS_TABLE_COLUMNS = [
        [
            'name' => 'id',
            'type' => Types::GUID,
        ],
        [
            'length' => 191,
            'name' => 'class',
            'type' => Types::STRING,
        ],
        [
            'length' => 10,
            'name' => 'method',
            'type' => Types::STRING,
        ],
        [
            'length' => 191,
            'name' => 'url',
            'type' => Types::STRING,
        ],
        [
            'length' => 50,
            'name' => 'status',
            'type' => Types::STRING,
        ],
        [
            'length' => 191,
            'name' => 'event',
            'notNull' => false,
            'type' => Types::STRING,
        ],
        [
            'name' => 'http_options',
            'notNull' => false,
            'type' => Types::TEXT,
        ],
        [
            'default' => 0,
            'length' => 11,
            'name' => 'current_attempt',
            'type' => Types::INTEGER,
        ],
        [
            'default' => 1,
            'length' => 11,
            'name' => 'max_attempt',
            'type' => Types::INTEGER,
        ],
        [
            'name' => 'send_after',
            'notNull' => false,
            'type' => Types::DATETIME_IMMUTABLE,
        ],
        [
            'name' => 'created_at',
            'type' => Types::DATETIME_IMMUTABLE,
        ],
        [
            'name' => 'updated_at',
            'type' => Types::DATETIME_IMMUTABLE,
        ],
    ];

    private const array WEBHOOKS_TABLE_INDEXES = [
        'send_after_idx' => ['status', 'send_after'],
    ];

    private const array WEBHOOK_RESULTS_TABLE_COLUMNS = [
        [
            'name' => 'id',
            'type' => Types::GUID,
        ],
        [
            'length' => 10,
            'name' => 'method',
            'type' => Types::STRING,
        ],
        [
            'name' => 'url',
            'type' => Types::STRING,
        ],
        [
            'name' => 'http_options',
            'notNull' => false,
            'type' => Types::TEXT,
        ],
        [
            'name' => 'response',
            'notNull' => false,
            'type' => Types::TEXT,
        ],
        [
            'name' => 'throwable',
            'notNull' => false,
            'type' => Types::TEXT,
        ],
        [
            'length' => 191,
            'name' => 'webhook_class',
            'type' => Types::STRING,
        ],
        [
            'name' => 'webhook_id',
            'type' => Types::GUID,
        ],
        [
            'name' => 'created_at',
            'type' => Types::DATETIME_IMMUTABLE,
        ],
        [
            'name' => 'updated_at',
            'type' => Types::DATETIME_IMMUTABLE,
        ],
    ];

    private ?Closure $extendWebhookResultsTable = null;

    private ?Closure $extendWebhooksTable = null;

    private readonly string $webhookResultsTable;

    private readonly string $webhooksTable;

    public function __construct(
        private readonly Connection $connection,
        ?string $webhooksTable = null,
        ?string $webhookResultsTable = null,
    ) {
        $this->webhooksTable = $webhooksTable ?? DoctrineDbalStore::DEFAULT_TABLE;
        $this->webhookResultsTable = $webhookResultsTable ?? DoctrineDbalResultStore::DEFAULT_TABLE;
    }

    /**
     * The callable receives the table and can return a new table built with Table::edit(),
     * otherwise the given table is used.
     */
    public function extendWebhookResultsTable(callable $callable): self
    {
        $this->extendWebhookResultsTable = $callable(...);

        return $this;
    }

    /**
     * The callable receives the table and can return a new table built with Table::edit(),
     * otherwise the given table is used.
     */
    public function extendWebhooksTable(callable $callable): self
    {
        $this->extendWebhooksTable = $callable(...);

        return $this;
    }

    /**
     * @return string[]
     *
     * @throws \Doctrine\DBAL\Exception
     */
    public function migrateStatements(): array
    {
        // @todo Remove this compatibility layer when Doctrine DBAL 3 and DBAL 4.4 support is dropped
        $isSchemaEditorSupported = \class_exists('Doctrine\\DBAL\\Schema\\SchemaEditor');

        $webhooksTable = $this->extendTable(
            $this->extendWebhooksTable,
            $isSchemaEditorSupported
                ? $this->createTable(
                    $this->webhooksTable,
                    self::WEBHOOKS_TABLE_COLUMNS,
                    self::WEBHOOKS_TABLE_INDEXES
                )
                : $this->createTableWithLegacyApi(
                    $this->webhooksTable,
                    self::WEBHOOKS_TABLE_COLUMNS,
                    self::WEBHOOKS_TABLE_INDEXES
                )
        );
        $webhookResultsTable = $this->extendTable(
            $this->extendWebhookResultsTable,
            $isSchemaEditorSupported
                ? $this->createTable($this->webhookResultsTable, self::WEBHOOK_RESULTS_TABLE_COLUMNS)
                : $this->createTableWithLegacyApi($this->webhookResultsTable, self::WEBHOOK_RESULTS_TABLE_COLUMNS)
        );

        // SchemaEditor rejects a mix of qualified and unqualified table names (for example "tenant.webhooks" with
        // the default results table), the Schema constructor still accepts it, as Schema::createTable() did
        $schema = $isSchemaEditorSupported && self::haveSameQualification($webhooksTable, $webhookResultsTable)
            ? Schema::editor()
                ->addTable($webhooksTable)
                ->addTable($webhookResultsTable)
                ->create()
            : new Schema([$webhooksTable, $webhookResultsTable]);

        return $schema->toSql($this->connection->getDatabasePlatform());
    }

    /**
     * @return string[]
     */
    public function rollbackStatements(): array
    {
        return [
            \sprintf('DROP TABLE %s;', $this->webhookResultsTable),
            \sprintf('DROP TABLE %s;', $this->webhooksTable),
        ];
    }

    private static function haveSameQualification(Table $firstTable, Table $secondTable): bool
    {
        return ($firstTable->getObjectName()->getQualifier() === null)
            === ($secondTable->getObjectName()->getQualifier() === null);
    }

    /**
     * @param list<array{name: non-empty-string, type: string, length?: int, notNull?: bool, default?: int}> $columns
     * @param array<non-empty-string, non-empty-list<non-empty-string>> $indexes
     */
    private function createTable(string $name, array $columns, ?array $indexes = null): Table
    {
        // Same exception as Schema::createTable() throws for an empty table name
        if ($name === '') {
            throw InvalidTableName::new($name);
        }

        $tableEditor = Table::editor()
            ->setUnquotedName($name)
            ->addPrimaryKeyConstraint(
                PrimaryKeyConstraint::editor()
                    ->setUnquotedColumnNames('id')
                    ->create()
            );

        foreach ($columns as $column) {
            $columnEditor = Column::editor()
                ->setUnquotedName($column['name'])
                ->setTypeName($column['type'])
                ->setNotNull($column['notNull'] ?? true);

            if (isset($column['length'])) {
                $columnEditor->setLength($column['length']);
            }

            if (isset($column['default'])) {
                $columnEditor->setDefaultValue($column['default']);
            }

            $tableEditor->addColumn($columnEditor->create());
        }

        foreach ($indexes ?? [] as $indexName => $indexColumns) {
            $tableEditor->addIndex(
                Index::editor()
                    ->setUnquotedName($indexName)
                    ->setUnquotedColumnNames(...$indexColumns)
                    ->create()
            );
        }

        return $tableEditor->create();
    }

    /**
     * @param list<array{name: non-empty-string, type: string, length?: int, notNull?: bool, default?: int}> $columns
     * @param array<non-empty-string, non-empty-list<non-empty-string>> $indexes
     *
     * @todo Remove when Doctrine DBAL 3 and DBAL 4.4 support is dropped
     */
    private function createTableWithLegacyApi(string $name, array $columns, ?array $indexes = null): Table
    {
        $table = new Table($name);

        foreach ($columns as $column) {
            $columnName = $column['name'];
            // Doctrine DBAL 3 adds a type comment for the immutable type, the mutable one keeps the SQL unchanged
            $type = $column['type'] === Types::DATETIME_IMMUTABLE ? Types::DATETIME_MUTABLE : $column['type'];
            unset($column['name'], $column['type']);
            $table->addColumn($columnName, $type, $column);
        }

        $table->setPrimaryKey(['id']);

        foreach ($indexes ?? [] as $indexName => $indexColumns) {
            $table->addIndex($indexColumns, $indexName);
        }

        return $table;
    }

    private function extendTable(?Closure $extend, Table $table): Table
    {
        if ($extend === null) {
            return $table;
        }

        $extendedTable = $extend($table);

        return $extendedTable instanceof Table ? $extendedTable : $table;
    }
}
