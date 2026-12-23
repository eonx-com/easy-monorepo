<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Stub\Connection;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\AbstractSchemaManager;

final class RowLockConnectionStub extends Connection
{
    /**
     * @var string[]
     */
    private array $fetchedQueries = [];

    /**
     * @return \Doctrine\DBAL\Schema\AbstractSchemaManager<\Doctrine\DBAL\Platforms\AbstractPlatform>
     */
    public function createSchemaManager(): AbstractSchemaManager
    {
        return parent::getDatabasePlatform()
            ->createSchemaManager($this);
    }

    public function fetchAssociative(string $query, array $params = [], array $types = []): array|false
    {
        $this->fetchedQueries[] = $query;

        return parent::fetchAssociative(\str_replace(' FOR UPDATE', '', $query), $params, $types);
    }

    public function getDatabase(): string
    {
        return 'main';
    }

    public function getDatabasePlatform(): AbstractPlatform
    {
        return new PostgreSQLPlatform();
    }

    /**
     * @return string[]
     */
    public function getFetchedQueries(): array
    {
        return $this->fetchedQueries;
    }
}
