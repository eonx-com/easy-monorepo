<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Doctrine\Provider;

use Closure;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\PrimaryKeyConstraint;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeRegistry;
use EonX\EasyBatch\Doctrine\Type\DateTimeWithMicroSecondsType;
use InvalidArgumentException;

final class DoctrineDbalStatementProvider
{
    private const string BATCH_ITEMS_SEARCH_INDEX = 'srch_depends_on';

    private const array BATCH_ITEMS_SEARCH_INDEX_COLUMNS = ['batch_id', 'depends_on_name', 'status', 'created_at'];

    private const string DEFAULT_BATCH_ITEM_TABLE = 'easy_batch_items';

    private const string DEFAULT_BATCH_TABLE = 'easy_batches';

    private const string PRIMARY_KEY_COLUMN = 'id';

    private ?Closure $extendBatchItemsTable = null;

    private ?Closure $extendBatchesTable = null;

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly string $batchesTable = self::DEFAULT_BATCH_TABLE,
        private readonly string $batchItemsTable = self::DEFAULT_BATCH_ITEM_TABLE,
    ) {
        $this->registerTypes();
    }

    public function extendBatchItemsTable(callable $callable): self
    {
        $this->extendBatchItemsTable = $callable(...);

        return $this;
    }

    public function extendBatchesTable(callable $callable): self
    {
        $this->extendBatchesTable = $callable(...);

        return $this;
    }

    /**
     * @return string[]
     *
     * @throws \Doctrine\DBAL\Exception
     */
    public function migrateStatements(): array
    {
        $batchesColumns = [
            ...self::getBatchesColumns(),
            ...self::getSharedColumns(),
        ];
        $batchItemsColumns = [
            ...self::getBatchItemsColumns(),
            ...self::getSharedColumns(),
        ];

        $batchesTable = $this->createTable($this->batchesTable, $batchesColumns);
        $batchItemsTable = $this->createTable($this->batchItemsTable, $batchItemsColumns, true);

        if ($this->extendBatchesTable !== null) {
            \call_user_func($this->extendBatchesTable, $batchesTable);
        }

        if ($this->extendBatchItemsTable !== null) {
            \call_user_func($this->extendBatchItemsTable, $batchItemsTable);
        }

        $schema = new Schema([$batchesTable, $batchItemsTable]);

        return $schema->toSql($this->connection->getDatabasePlatform());
    }

    /**
     * @return string[]
     */
    public function rollbackStatements(): array
    {
        return [
            \sprintf('DROP TABLE %s;', $this->batchItemsTable),
            \sprintf('DROP TABLE %s;', $this->batchesTable),
        ];
    }

    /**
     * @return list<array{name: non-empty-string, type: string, notNull?: bool, length?: int}>
     */
    private static function getBatchItemsColumns(): array
    {
        return [
            ['name' => 'batch_id', 'type' => 'guid'],
            ['name' => 'attempts', 'type' => 'integer'],
            ['name' => 'max_attempts', 'type' => 'integer'],
            ['name' => 'encrypted', 'type' => 'integer'],
            ['name' => 'message', 'notNull' => false, 'type' => 'text'],
            ['length' => 191, 'name' => 'depends_on_name', 'notNull' => false, 'type' => 'string'],
        ];
    }

    /**
     * @return list<array{name: non-empty-string, type: string, notNull?: bool, length?: int}>
     */
    private static function getBatchesColumns(): array
    {
        return [
            ['name' => 'cancelled', 'type' => 'integer'],
            ['name' => 'failed', 'type' => 'integer'],
            ['name' => 'succeeded', 'type' => 'integer'],
            ['name' => 'processed', 'type' => 'integer'],
            ['name' => 'total', 'type' => 'integer'],
            ['name' => 'parent_batch_item_id', 'notNull' => false, 'type' => 'guid'],
        ];
    }

    /**
     * @return list<array{name: non-empty-string, type: string, notNull?: bool, length?: int}>
     */
    private static function getSharedColumns(): array
    {
        return [
            ['name' => self::PRIMARY_KEY_COLUMN, 'type' => 'guid'],
            ['length' => 191, 'name' => 'class', 'type' => 'string'],
            ['name' => 'metadata', 'notNull' => false, 'type' => 'text'],
            ['length' => 191, 'name' => 'name', 'notNull' => false, 'type' => 'string'],
            ['length' => 50, 'name' => 'status', 'type' => 'string'],
            ['name' => 'requires_approval', 'type' => 'integer'],
            ['name' => 'throwable', 'notNull' => false, 'type' => 'text'],
            ['length' => 191, 'name' => 'type', 'notNull' => false, 'type' => 'string'],
            ['name' => 'cancelled_at', 'notNull' => false, 'type' => DateTimeWithMicroSecondsType::NAME],
            ['name' => 'started_at', 'notNull' => false, 'type' => DateTimeWithMicroSecondsType::NAME],
            ['name' => 'finished_at', 'notNull' => false, 'type' => DateTimeWithMicroSecondsType::NAME],
            ['name' => 'created_at', 'type' => DateTimeWithMicroSecondsType::NAME],
            ['name' => 'updated_at', 'type' => DateTimeWithMicroSecondsType::NAME],
        ];
    }

    /**
     * @param list<array{name: non-empty-string, type: string, notNull?: bool, length?: int}> $columns
     *
     * @todo Remove when Doctrine DBAL 3 support is dropped
     */
    private function createLegacyTable(string $name, array $columns, bool $withSearchIndex = false): Table
    {
        $table = new Table($name);

        foreach ($columns as $column) {
            $options = [];

            if (isset($column['notNull'])) {
                $options['notNull'] = $column['notNull'];
            }

            if (isset($column['length'])) {
                $options['length'] = $column['length'];
            }

            $table->addColumn($column['name'], $column['type'], $options);
        }

        $table->setPrimaryKey([self::PRIMARY_KEY_COLUMN]);

        // Index for pagination over items
        if ($withSearchIndex) {
            $table->addIndex(self::BATCH_ITEMS_SEARCH_INDEX_COLUMNS, self::BATCH_ITEMS_SEARCH_INDEX);
        }

        return $table;
    }

    /**
     * @param list<array{name: non-empty-string, type: string, notNull?: bool, length?: int}> $columns
     */
    private function createTable(string $name, array $columns, bool $withSearchIndex = false): Table
    {
        // @todo Remove when Doctrine DBAL 3 support is dropped
        if (\method_exists(Table::class, 'editor') === false) {
            return $this->createLegacyTable($name, $columns, $withSearchIndex);
        }

        if ($name === '') {
            throw new InvalidArgumentException('Table name must not be empty.');
        }

        $nameParts = \explode('.', $name, 2);
        $tableEditor = \count($nameParts) === 2 && $nameParts[0] !== '' && $nameParts[1] !== ''
            ? Table::editor()->setUnquotedName($nameParts[1], $nameParts[0])
            : Table::editor()->setUnquotedName($name);

        foreach ($columns as $column) {
            $columnEditor = Column::editor()
                ->setUnquotedName($column['name'])
                ->setTypeName($column['type'])
                ->setNotNull($column['notNull'] ?? true);

            if (isset($column['length'])) {
                $columnEditor->setLength($column['length']);
            }

            $tableEditor->addColumn($columnEditor->create());
        }

        $tableEditor->addPrimaryKeyConstraint(
            PrimaryKeyConstraint::editor()
                ->setUnquotedColumnNames(self::PRIMARY_KEY_COLUMN)
                ->create()
        );

        // Index for pagination over items
        if ($withSearchIndex) {
            $tableEditor->addIndex(
                Index::editor()
                    ->setUnquotedName(self::BATCH_ITEMS_SEARCH_INDEX)
                    ->setUnquotedColumnNames(...self::BATCH_ITEMS_SEARCH_INDEX_COLUMNS)
                    ->create()
            );
        }

        return $tableEditor->create();
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    private function registerTypes(): void
    {
        $configuration = $this->connection->getConfiguration();

        // @todo Remove the legacy branch when Doctrine DBAL < 4.6 support is dropped
        if (\method_exists($configuration, 'getTypeProvider') === false) {
            if (Type::hasType(DateTimeWithMicroSecondsType::NAME) === false) {
                Type::addType(DateTimeWithMicroSecondsType::NAME, DateTimeWithMicroSecondsType::class);
            }

            return;
        }

        $typeProvider = $configuration->getTypeProvider();

        if ($typeProvider->has(DateTimeWithMicroSecondsType::NAME)) {
            return;
        }

        // A custom type provider (e.g. DoctrineBundle's TypeProviderGlobalFallback) can fall back
        // to the global type registry, so register the type there when the provider cannot accept it
        $typeRegistry = $typeProvider;

        if ($typeRegistry instanceof TypeRegistry === false) {
            $typeRegistry = new Configuration()
                ->getTypeProvider();
        }

        if ($typeRegistry instanceof TypeRegistry && $typeRegistry->has(DateTimeWithMicroSecondsType::NAME) === false) {
            $typeRegistry->register(DateTimeWithMicroSecondsType::NAME, new DateTimeWithMicroSecondsType());
        }
    }
}
