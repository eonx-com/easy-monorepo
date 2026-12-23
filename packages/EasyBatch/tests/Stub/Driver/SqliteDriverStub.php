<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Stub\Driver;

use Doctrine\DBAL\Connection as DbalConnection;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\API\ExceptionConverter;
use Doctrine\DBAL\Driver\API\SQLite\ExceptionConverter as SqliteExceptionConverter;
use Doctrine\DBAL\Driver\PDO\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Schema\AbstractSchemaManager;
use PDO;

final class SqliteDriverStub implements Driver
{
    public function connect(array $params): Connection
    {
        return new Connection(new PDO('sqlite::memory:'));
    }

    public function getDatabasePlatform(mixed ...$arguments): AbstractPlatform
    {
        /** @var class-string<\Doctrine\DBAL\Platforms\AbstractPlatform> $platformClass */
        $platformClass = \str_replace('AbstractPlatform', 'SqlitePlatform', AbstractPlatform::class);

        return new $platformClass();
    }

    public function getExceptionConverter(): ExceptionConverter
    {
        return new SqliteExceptionConverter();
    }

    /**
     * @return \Doctrine\DBAL\Schema\AbstractSchemaManager<\Doctrine\DBAL\Platforms\AbstractPlatform>
     *
     * @todo Remove when Doctrine DBAL 3 support is dropped
     */
    public function getSchemaManager(DbalConnection $conn, AbstractPlatform $platform): AbstractSchemaManager
    {
        return $platform->createSchemaManager($conn);
    }
}
