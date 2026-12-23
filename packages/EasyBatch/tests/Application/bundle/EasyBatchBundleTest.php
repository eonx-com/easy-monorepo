<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Bundle;

use Carbon\Carbon;
use EonX\EasyBatch\Common\Exception\BatchItemCannotBeEncryptedException;
use EonX\EasyBatch\Common\Factory\BatchFactoryInterface;
use EonX\EasyBatch\Common\Factory\BatchItemFactoryInterface;
use EonX\EasyBatch\Common\Iterator\BatchItemIteratorInterface;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\BatchItemIteratorConfig;
use EonX\EasyBatch\Common\ValueObject\MessageWrapper;
use EonX\EasyBatch\Messenger\Factory\BatchItemLockFactoryInterface;
use EonX\EasyBatch\Messenger\Stamp\BatchItemStamp;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class EasyBatchBundleTest extends AbstractApplicationTestCase
{
    /**
     * @see testLockUsesTtlFromConfig
     */
    public static function provideLockTtlData(): iterable
    {
        yield 'default' => [
            'environment' => 'test',
            'expectedTtl' => null,
        ];

        /**
         * @see packages/EasyBatch/tests/Fixture/app/config/packages/custom_config
         */
        yield 'custom' => [
            'environment' => 'custom_config',
            'expectedTtl' => 12.5,
        ];
    }

    /**
     * @see testItemsAreReadInPagesOfConfiguredSize
     */
    public static function providePageSizeData(): iterable
    {
        yield 'default' => [
            'environment' => 'test',
            'batchesTable' => 'easy_batches',
            'batchItemsTable' => 'easy_batch_items',
            'itemsCount' => 16,
            'expectedPageSizes' => [15, 1],
        ];

        /**
         * @see packages/EasyBatch/tests/Fixture/app/config/packages/custom_config
         */
        yield 'custom' => [
            'environment' => 'custom_config',
            'batchesTable' => 'some_batches',
            'batchItemsTable' => 'some_batch_items',
            'itemsCount' => 5,
            'expectedPageSizes' => [2, 2, 1],
        ];
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/packages/middleware_in_config
     */
    public function testBatchIsProcessedOnceWhenMiddlewareIsAlsoInConfig(): void
    {
        self::bootKernel(['environment' => 'middleware_in_config']);
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);

        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message']);
        self::assertBatchData(['processed' => 1, 'status' => 'succeeded'], (string) $batch->getId());
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/bundles.php
     */
    #[RunInSeparateProcess]
    public function testBatchIsProcessedWhenEasyEncryptionIsNotInstalled(): void
    {
        self::bootKernelWithoutEasyEncryption();
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);

        self::consumeAsyncMessages();

        self::assertBatchData(['status' => 'succeeded'], (string) $batch->getId());
    }

    public function testBatchIsStoredWithMicrosecondsByDefault(): void
    {
        self::initDatabase();
        Carbon::setTestNow('2025-01-02 03:04:05.678901 UTC');

        $batch = self::dispatchBatch([new SomeMessage('some-message')]);

        self::assertBatchData(['created_at' => '2025-01-02 03:04:05.678901'], (string) $batch->getId());
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/packages/custom_config
     */
    public function testBatchIsStoredWithTablesAndDateTimeFormatFromConfig(): void
    {
        self::bootKernel(['environment' => 'custom_config']);
        self::initDatabase('some_batches', 'some_batch_items');
        Carbon::setTestNow('2025-01-02 03:04:05.678901 UTC');

        self::getService(MessageBusInterface::class)->dispatch(
            new Batch()
                ->setItems([new SomeMessage('some-message')])
        );
        self::consumeAsyncMessages();

        self::assertSame(
            [['created_at' => '2025-01-02 03:04', 'status' => 'succeeded']],
            self::getConnection()->fetchAllAssociative('SELECT created_at, status FROM some_batches')
        );
        self::assertSame(
            [['created_at' => '2025-01-02 03:04', 'status' => 'succeeded']],
            self::getConnection()->fetchAllAssociative('SELECT created_at, status FROM some_batch_items')
        );
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/services_bus_without_middleware.php
     */
    public function testBusWithoutMiddlewareIsNotChanged(): void
    {
        self::bootKernel(['environment' => 'bus_without_middleware']);
        self::initDatabase();
        /** @var \Symfony\Component\Messenger\MessageBusInterface $bus */
        $bus = self::getService('some_bus_without_middleware');

        $bus->dispatch(new Batch());
        $batchesCount = self::getConnection()->fetchOne('SELECT COUNT(*) FROM easy_batches');
        $batch = self::dispatchBatch([]);

        self::assertSame(0, $batchesCount);
        self::assertBatchData(['status' => 'succeeded'], (string) $batch->getId());
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/services_custom_batch_item_transformer.php
     */
    public function testCustomBatchItemTransformerWithoutEncryptorIsUsed(): void
    {
        self::bootKernel(['environment' => 'custom_batch_item_transformer']);

        $batchItem = self::getService(BatchItemFactoryInterface::class)->create('some-batch-id');

        self::assertSame('some-custom-name', $batchItem->getName());
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/services_custom_id_strategies.php
     */
    public function testCustomIdStrategiesAreUsed(): void
    {
        self::bootKernel(['environment' => 'custom_id_strategies']);
        self::initDatabase();

        $batch = self::dispatchBatch([new SomeMessage('some-message')]);

        self::assertSame('some-batch-id', $batch->getId());
        self::assertSame('some-batch-item-id', self::getItemsData($batch)[0]['id']);
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/bundles.php
     */
    #[RunInSeparateProcess]
    public function testItemCannotBeEncryptedWhenEasyEncryptionIsNotInstalled(): void
    {
        self::bootKernelWithoutEasyEncryption();
        self::initDatabase();

        $this->expectException(BatchItemCannotBeEncryptedException::class);
        $this->expectExceptionMessage(
            'In order to use message encryption feature you must install eonx-com/easy-encryption'
        );

        self::dispatchBatch([
            new MessageWrapper(new SomeMessage('some-message'))
                ->setEncrypted(),
        ]);
    }

    /**
     * @param int[] $expectedPageSizes
     */
    #[DataProvider('providePageSizeData')]
    public function testItemsAreReadInPagesOfConfiguredSize(
        string $environment,
        string $batchesTable,
        string $batchItemsTable,
        int $itemsCount,
        array $expectedPageSizes,
    ): void {
        self::bootKernel(['environment' => $environment]);
        self::initDatabase($batchesTable, $batchItemsTable);
        $batch = self::dispatchBatch(\array_fill(0, $itemsCount, new SomeMessage('some-message')));
        $pageSizes = [];
        $config = new BatchItemIteratorConfig($batch->getIdOrFail(), static function (): void {})
            ->setCurrentPageCallback(static function (array $items) use (&$pageSizes): void {
                $pageSizes[] = \count($items);
            });

        self::getService(BatchItemIteratorInterface::class)->iterateThroughItems($config);

        self::assertSame($expectedPageSizes, \array_slice($pageSizes, 0, \count($expectedPageSizes)));
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/services_replaced_batch_objects.php
     */
    public function testListenerReplacesCreatedBatchObjects(): void
    {
        self::bootKernel(['environment' => 'replaced_batch_objects']);
        $batchFactory = self::getService(BatchFactoryInterface::class);

        $batchFromCallable = $batchFactory->createFromCallable(static fn(): array => []);
        $batchFromIterable = $batchFactory->createFromIterable([]);
        $batchItem = self::getService(BatchItemFactoryInterface::class)->create('some-batch-id');

        self::assertSame('replaced-batch', $batchFromCallable->getName());
        self::assertSame('replaced-batch', $batchFromIterable->getName());
        self::assertSame('replaced-batch-item', $batchItem->getName());
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/services_replaced_batch_objects.php
     */
    public function testListenerReplacesStoredBatchObjects(): void
    {
        self::bootKernel(['environment' => 'replaced_batch_objects']);

        $batch = self::getService(BatchFactoryInterface::class)->createFromArray(['id' => 'some-batch-id']);
        $batchItem = self::getService(BatchItemFactoryInterface::class)->createFromArray([
            'batch_id' => 'some-batch-id',
            'id' => 'some-item-id',
        ]);

        self::assertSame('replaced-some-batch-id', $batch->getId());
        self::assertSame('replaced-some-item-id', $batchItem->getId());
    }

    #[DataProvider('provideLockTtlData')]
    public function testLockUsesTtlFromConfig(string $environment, ?float $expectedTtl): void
    {
        self::bootKernel(['environment' => $environment]);

        $lockData = self::getService(BatchItemLockFactoryInterface::class)->createFromEnvelope(
            new Envelope(new SomeMessage('some-message'), [new BatchItemStamp('some-item-id')])
        );

        self::assertSame('easy_batch_item_some-item-id', $lockData->getResource());
        self::assertSame($expectedTtl, $lockData->getTtl());
        self::assertTrue($lockData->shouldRetry());
    }

    private static function bootKernelWithoutEasyEncryption(): void
    {
        foreach (\spl_autoload_functions() as $autoloader) {
            \spl_autoload_unregister($autoloader);
            \spl_autoload_register(static function (string $class) use ($autoloader): void {
                if ($class !== EncryptorInterface::class) {
                    $autoloader($class);
                }
            });
        }

        self::bootKernel(['environment' => 'no_easy_encryption']);
    }
}
