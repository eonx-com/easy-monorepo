<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Stub\Driver;

use ArrayObject;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\API\ExceptionConverter;
use Doctrine\DBAL\Driver\API\SQLite\ExceptionConverter as SqliteExceptionConverter;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\PDO\Connection as PdoConnection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use EonX\EasyPagination\Tests\Stub\Connection\RowsEstimateConnectionStub;
use PDO;

final readonly class RowsEstimateDriverStub implements Driver
{
    /**
     * @var \ArrayObject<int, string>
     */
    private ArrayObject $queries;

    public function __construct(
        private AbstractPlatform $platform,
        private int $estimateFactor = 1,
    ) {
        $this->queries = new ArrayObject();
    }

    public function connect(array $params): DriverConnection
    {
        return new RowsEstimateConnectionStub(
            new PdoConnection(new PDO('sqlite::memory:')),
            $this->queries,
            $this->estimateFactor
        );
    }

    public function getDatabasePlatform(mixed $versionProvider = null): AbstractPlatform
    {
        return $this->platform;
    }

    public function getExceptionConverter(): ExceptionConverter
    {
        return new SqliteExceptionConverter();
    }

    /**
     * @return string[]
     */
    public function getQueries(): array
    {
        return $this->queries->getArrayCopy();
    }

    /**
     * @return \Doctrine\DBAL\Schema\AbstractSchemaManager<\Doctrine\DBAL\Platforms\AbstractPlatform>
     *
     * @todo Remove when Doctrine DBAL 3 support is dropped
     */
    public function getSchemaManager(Connection $conn, AbstractPlatform $platform): AbstractSchemaManager
    {
        return $platform->createSchemaManager($conn);
    }

    public function resetQueries(): void
    {
        $this->queries->exchangeArray([]);
    }
}
