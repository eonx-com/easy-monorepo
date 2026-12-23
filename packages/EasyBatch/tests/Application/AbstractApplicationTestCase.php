<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application;

use Carbon\Carbon;
use Doctrine\DBAL\Connection;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyBatch\Tests\Fixture\App\Kernel\ApplicationKernel;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\MessageRecorder;
use EonX\EasyTest\Common\Trait\ContainerServiceTrait;
use EonX\EasyTest\Common\Trait\MessengerAssertionsTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Messenger\MessageBusInterface;

abstract class AbstractApplicationTestCase extends KernelTestCase
{
    use ContainerServiceTrait;
    use MessengerAssertionsTrait;

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();

        new Filesystem()
            ->remove(__DIR__ . '/../Fixture/app/var');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param array<string, int|string|null> $expectedData
     */
    protected static function assertBatchData(array $expectedData, int|string $batchId): void
    {
        $data = self::getConnection()->fetchAssociative('SELECT * FROM easy_batches WHERE id = ?', [$batchId]);

        self::assertIsArray($data);
        self::assertSame([], \array_diff_key($expectedData, $data));
        self::assertSame($expectedData, \array_intersect_key(\array_replace($expectedData, $data), $expectedData));
    }

    /**
     * @param string[] $expectedValues
     */
    protected static function assertHandledMessages(array $expectedValues): void
    {
        self::assertSame($expectedValues, self::getService(MessageRecorder::class)->getValues());
    }

    protected static function consumeOneAsyncMessage(): void
    {
        self::assertNotNull(self::$kernel);

        $tester = new CommandTester(new Application(self::$kernel)->find('messenger:consume'));
        $tester->execute(['--limit' => 1, '--time-limit' => 5, 'receivers' => ['async']]);

        $tester->assertCommandIsSuccessful();
    }

    /**
     * @param iterable<object> $items
     */
    protected static function dispatchBatch(iterable $items): Batch
    {
        $batch = new Batch()
            ->setItems($items);
        self::getService(MessageBusInterface::class)->dispatch($batch);

        return $batch;
    }

    protected static function fetchJsonValue(string $table, string $column, string $path): mixed
    {
        return self::getConnection()->fetchOne(
            \sprintf('SELECT json_extract(%s, ?) FROM %s', $column, $table),
            [$path]
        );
    }

    protected static function getConnection(): Connection
    {
        return self::getService(Connection::class);
    }

    /**
     * @return list<array<string, int|string|null>>
     */
    protected static function getItemsData(Batch $batch): array
    {
        /** @var list<array<string, int|string|null>> $items */
        $items = self::getConnection()->fetchAllAssociative(
            'SELECT * FROM easy_batch_items WHERE batch_id = ? ORDER BY created_at, rowid',
            [$batch->getId()]
        );

        return $items;
    }

    protected static function getKernelClass(): string
    {
        return ApplicationKernel::class;
    }

    protected static function initDatabase(
        string $batchesTable = 'easy_batches',
        string $batchItemsTable = 'easy_batch_items',
    ): void {
        $connection = self::getConnection();
        $provider = new DoctrineDbalStatementProvider($connection, $batchesTable, $batchItemsTable);

        foreach ($provider->migrateStatements() as $statement) {
            $connection->executeStatement($statement);
        }
    }
}
