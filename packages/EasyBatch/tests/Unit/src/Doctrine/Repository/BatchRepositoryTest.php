<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Unit\Doctrine\Repository;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Doctrine\Repository\BatchRepository;
use EonX\EasyBatch\Tests\Stub\Connection\RowLockConnectionStub;
use EonX\EasyBatch\Tests\Stub\Driver\SqliteDriverStub;
use EonX\EasyBatch\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class BatchRepositoryTest extends AbstractUnitTestCase
{
    /**
     * @todo Remove when Doctrine DBAL 3 support is dropped
     */
    #[RunInSeparateProcess]
    public function testUpdateAtomicDoesNotLockRowWhenSqlitePlatformHasOldName(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if (\str_ends_with($class, '\SQLitePlatform')) {
                    return;
                }

                $autoloader($class);

                if (\str_ends_with($class, '\SqlitePlatform') && \class_exists($class, false) === false) {
                    $autoloader(\str_replace('\SqlitePlatform', '\SQLitePlatform', $class));
                }
            });
        }
        $connection = DriverManager::getConnection(['driverClass' => SqliteDriverStub::class]);
        $connection->executeStatement('CREATE TABLE easy_batches (id VARCHAR(36), total INTEGER)');
        $connection->insert('easy_batches', ['id' => 'some-batch-id', 'total' => 1]);
        $sut = $this->createBatchRepository($connection);

        $sut->updateAtomic(
            new Batch()
                ->setId('some-batch-id'),
            static fn(Batch $freshBatch): Batch => $freshBatch->setTotal(5)
        );

        self::assertSame(5, $connection->fetchOne('SELECT total FROM easy_batches'));
    }

    public function testUpdateAtomicLocksRow(): void
    {
        /** @var \EonX\EasyBatch\Tests\Stub\Connection\RowLockConnectionStub $connection */
        $connection = DriverManager::getConnection([
            'driver' => 'pdo_sqlite',
            'memory' => true,
            'wrapperClass' => RowLockConnectionStub::class,
        ]);
        $connection->executeStatement('CREATE TABLE easy_batches (id VARCHAR(36), total INTEGER)');
        $connection->insert('easy_batches', ['id' => 'some-batch-id', 'total' => 1]);
        $sut = $this->createBatchRepository($connection);

        $sut->updateAtomic(
            new Batch()
                ->setId('some-batch-id'),
            static fn(Batch $freshBatch): Batch => $freshBatch->setTotal(5)
        );

        self::assertSame(
            'SELECT * FROM easy_batches WHERE id = :id FOR UPDATE',
            $connection->getFetchedQueries()[0]
        );
        self::assertSame(5, $connection->fetchOne('SELECT total FROM easy_batches'));
    }

    private function createBatchRepository(Connection $connection): BatchRepository
    {
        return new BatchRepository(
            $this->getBatchFactory(),
            $this->getIdStrategy(),
            $this->getBatchTransformer(),
            $connection,
            'easy_batches'
        );
    }
}
