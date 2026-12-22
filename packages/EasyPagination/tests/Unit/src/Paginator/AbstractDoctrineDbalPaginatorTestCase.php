<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Unit\Paginator;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\DriverManager;
use EonX\EasyPagination\Tests\Stub\Enum\Status;
use EonX\EasyPagination\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Uid\Uuid;

abstract class AbstractDoctrineDbalPaginatorTestCase extends AbstractUnitTestCase
{
    protected ?Connection $connection = null;

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    protected static function addChildItemToTable(Connection $connection, string $title, Uuid $itemId): void
    {
        $connection->insert('child_items', [
            'child_title' => $title,
            'item_id' => $itemId,
        ]);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    protected static function addItemToTable(Connection $connection, string $title, ?Status $status = null): void
    {
        $connection->insert('items', ['title' => $title, 'status' => $status?->value]);
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    protected static function createChildItemsTable(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE child_items ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, '
            . 'child_title VARCHAR(255) DEFAULT NULL, '
            . 'item_id INTEGER NOT NULL, '
            . 'FOREIGN KEY (item_id) REFERENCES items (id))'
        );
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    protected static function createItemsTable(Connection $connection): void
    {
        $connection->executeStatement(
            'CREATE TABLE items ('
            . 'id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, '
            . 'title VARCHAR(255) DEFAULT NULL, '
            . 'status VARCHAR(255) DEFAULT NULL)'
        );
    }

    /**
     * @throws \Doctrine\DBAL\Exception
     */
    protected function getDoctrineDbalConnection(?Driver $driver = null): Connection
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $this->connection = $driver !== null
            ? new Connection([], $driver)
            : DriverManager::getConnection([
                'driver' => 'pdo_sqlite',
                'memory' => true,
            ]);

        return $this->connection;
    }
}
