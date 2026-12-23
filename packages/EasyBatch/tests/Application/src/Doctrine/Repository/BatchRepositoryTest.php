<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Doctrine\Repository;

use EonX\EasyBatch\Common\Exception\BatchNotFoundException;
use EonX\EasyBatch\Common\Exception\BatchObjectIdRequiredException;
use EonX\EasyBatch\Common\Exception\BatchObjectNotSavedException;
use EonX\EasyBatch\Common\Repository\BatchRepositoryInterface;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Doctrine\Repository\BatchRepository;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class BatchRepositoryTest extends AbstractApplicationTestCase
{
    private BatchRepository $sut;

    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
        /** @var \EonX\EasyBatch\Doctrine\Repository\BatchRepository $sut */
        $sut = self::getService(BatchRepositoryInterface::class);
        $this->sut = $sut;
    }

    /**
     * @see testSaveThrowsExceptionWhenNoRowIsChanged
     */
    public static function provideNotSavedBatchData(): iterable
    {
        yield 'insert' => [
            'operation' => 'INSERT',
            'expectedMessage' => 'Batch with id some-batch-id was not inserted in database',
        ];

        yield 'update' => [
            'operation' => 'UPDATE',
            'expectedMessage' => 'Batch with id some-batch-id was not updated in database',
        ];
    }

    public function testFindNestedOrFailReturnsBatchOfParentItem(): void
    {
        $this->sut->save(
            new Batch()
                ->setId('some-batch-id')
                ->setParentBatchItemId('some-parent-item-id')
        );

        $result = $this->sut->findNestedOrFail('some-parent-item-id');

        self::assertSame('some-batch-id', $result->getId());
        self::assertSame('some-parent-item-id', $result->getParentBatchItemId());
    }

    public function testFindNestedOrFailThrowsExceptionWhenBatchDoesNotExist(): void
    {
        $this->expectException(BatchNotFoundException::class);
        $this->expectExceptionMessage('Batch for parent_batch_item_id "some-parent-item-id" not found');

        $this->sut->findNestedOrFail('some-parent-item-id');
    }

    public function testFindOrFailThrowsExceptionWhenBatchDoesNotExist(): void
    {
        $this->expectException(BatchNotFoundException::class);
        $this->expectExceptionMessage('Batch for id "some-batch-id" not found');

        $this->sut->findOrFail('some-batch-id');
    }

    public function testFindReturnsSameBatchUntilReset(): void
    {
        $this->sut->save(new Batch()->setId('some-batch-id'));
        $batch = $this->sut->find('some-batch-id');

        $batchBeforeReset = $this->sut->find('some-batch-id');
        $batchAfterReset = $this->sut->reset()
            ->find('some-batch-id');

        self::assertSame($batch, $batchBeforeReset);
        self::assertNotSame($batch, $batchAfterReset);
        self::assertSame('some-batch-id', $batchAfterReset?->getId());
    }

    public function testSaveIgnoresDataWithoutColumnInTable(): void
    {
        self::getConnection()->executeStatement('ALTER TABLE easy_batches DROP COLUMN metadata');

        $this->sut->save(
            new Batch()
                ->setId('some-batch-id')
                ->setMetadata(['some-key' => 'some-value'])
                ->setTotal(5)
        );

        self::assertBatchData(['total' => 5], 'some-batch-id');
    }

    #[DataProvider('provideNotSavedBatchData')]
    public function testSaveThrowsExceptionWhenNoRowIsChanged(string $operation, string $expectedMessage): void
    {
        $batch = new Batch()
            ->setId('some-batch-id');
        if ($operation === 'UPDATE') {
            $this->sut->save($batch);
        }
        self::getConnection()->executeStatement(\sprintf(
            'CREATE TRIGGER some_trigger BEFORE %s ON easy_batches BEGIN SELECT RAISE(IGNORE); END',
            $operation
        ));

        $this->expectException(BatchObjectNotSavedException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->sut->save($batch);
    }

    public function testUpdateAtomicCommitsOwnTransactionAfterCallInsideTransaction(): void
    {
        $connection = self::getConnection();
        $batch = $this->sut->save(new Batch()->setId('some-batch-id'));
        $connection->beginTransaction();
        $this->sut->updateAtomic($batch, static fn(Batch $freshBatch): Batch => $freshBatch->setTotal(5));
        $connection->commit();

        $isTransactionActiveInCallback = false;
        $this->sut->updateAtomic(
            $batch,
            static function (Batch $freshBatch) use ($connection, &$isTransactionActiveInCallback): Batch {
                $isTransactionActiveInCallback = $connection->isTransactionActive();

                return $freshBatch->setTotal(10);
            }
        );

        self::assertTrue($isTransactionActiveInCallback);
        self::assertFalse($connection->isTransactionActive());
        self::assertBatchData(['total' => 10], 'some-batch-id');
    }

    public function testUpdateAtomicRollsBackOnlyItsChangesInsideTransaction(): void
    {
        $connection = self::getConnection();
        $exceptionMessage = null;
        $batch = $this->sut->save(new Batch()->setId('some-batch-id'));
        $connection->beginTransaction();
        $this->sut->updateAtomic($batch, static fn(Batch $freshBatch): Batch => $freshBatch->setTotal(5));

        try {
            $this->sut->updateAtomic($batch, function (Batch $freshBatch): never {
                $this->sut->save($freshBatch->setTotal(10));

                throw new RuntimeException('some-error');
            });
        } catch (RuntimeException $exception) {
            $exceptionMessage = $exception->getMessage();
        }
        $connection->commit();

        self::assertSame('some-error', $exceptionMessage);
        self::assertBatchData(['total' => 5], 'some-batch-id');
    }

    public function testUpdateAtomicRollsBackTransactionWhenCallbackFails(): void
    {
        $batch = $this->sut->save(new Batch()->setId('some-batch-id'));
        $exceptionMessage = null;

        try {
            $this->sut->updateAtomic($batch, function (Batch $freshBatch): never {
                $this->sut->save($freshBatch->setTotal(10));

                throw new RuntimeException('some-error');
            });
        } catch (RuntimeException $exception) {
            $exceptionMessage = $exception->getMessage();
        }

        self::assertSame('some-error', $exceptionMessage);
        self::assertFalse(self::getConnection()->isTransactionActive());
        self::assertBatchData(['total' => 0], 'some-batch-id');
    }

    public function testUpdateAtomicThrowsExceptionWhenBatchDoesNotExist(): void
    {
        $this->expectException(BatchNotFoundException::class);
        $this->expectExceptionMessage('Batch for id "some-batch-id" not found');

        $this->sut->updateAtomic(
            new Batch()
                ->setId('some-batch-id'),
            static fn(Batch $freshBatch): Batch => $freshBatch
        );
    }

    public function testUpdateAtomicThrowsExceptionWhenBatchHasNoId(): void
    {
        $this->expectException(BatchObjectIdRequiredException::class);
        $this->expectExceptionMessage('Batch ID is required to update it.');

        $this->sut->updateAtomic(new Batch(), static fn(Batch $freshBatch): Batch => $freshBatch);
    }
}
