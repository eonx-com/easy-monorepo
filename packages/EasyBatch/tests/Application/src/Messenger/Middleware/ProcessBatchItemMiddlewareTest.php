<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\Middleware;

use Carbon\Carbon;
use Doctrine\DBAL\Exception\DriverException;
use EonX\EasyBatch\Common\Event\BatchCompletedEvent;
use EonX\EasyBatch\Common\Event\BatchItemCompletedEvent;
use EonX\EasyBatch\Common\Exception\BatchCancelledException;
use EonX\EasyBatch\Common\Exception\BatchItemNotHandledException;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\MessageWrapper;
use EonX\EasyBatch\Messenger\Message\ProcessBatchForBatchItemMessage;
use EonX\EasyBatch\Messenger\Message\UpdateBatchItemMessage;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\BatchObjectsAwareMessage;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBatch\Tests\Fixture\App\Message\UnhandledMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\BatchEventRecorder;
use EonX\EasyLock\Common\Exception\ShouldRetryException;
use EonX\EasyLock\Common\Locker\LockerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Messenger\Exception\NoHandlerForMessageException;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;

final class ProcessBatchItemMiddlewareTest extends AbstractApplicationTestCase
{
    /**
     * @see testItemIsNotProcessedAgain
     */
    public static function provideNotProcessableItemData(): iterable
    {
        yield 'item is completed' => [
            'itemData' => ['status' => 'succeeded'],
        ];

        yield 'item has no attempts left' => [
            'itemData' => ['attempts' => 1, 'status' => 'failed_pending_retry'],
        ];
    }

    public function testBatchFailsByEmergencyMessageWhenItemFailsAndBatchCannotBeSaved(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('failing-message', 1)]);
        self::failOnUpdate('easy_batches', 'NEW.metadata IS NULL');

        self::consumeAsyncMessages();

        self::assertHandledMessages(['failing-message']);
        self::assertCountOfMessagesSentToAsyncTransport(1, ProcessBatchForBatchItemMessage::class);
        self::assertBatchData(['failed' => 1, 'processed' => 1, 'status' => 'failed'], (string) $batch->getId());
    }

    public function testBatchFailsWhenItemFails(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('failing-message', 1), new SomeMessage('some-message')]);

        self::consumeAsyncMessages([[RuntimeException::class => 0]]);

        self::assertHandledMessages(['failing-message', 'some-message']);
        self::assertBatchData(
            ['failed' => 1, 'processed' => 2, 'status' => 'failed', 'succeeded' => 1],
            (string) $batch->getId()
        );
        self::assertStringContainsString(
            'Message \"failing-message\" failed.',
            (string) self::getItemsData($batch)[0]['throwable']
        );
    }

    public function testBatchIsProcessedByEmergencyMessageWhenItCannotBeSaved(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('some-message'))
                ->setMaxAttempts(2),
        ]);
        self::failOnUpdate('easy_batches', 'NEW.metadata IS NULL');

        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message']);
        self::assertCountOfMessagesSentToAsyncTransport(1, ProcessBatchForBatchItemMessage::class);
        self::assertBatchData(
            ['processed' => 1, 'status' => 'succeeded', 'succeeded' => 1],
            (string) $batch->getId()
        );
        self::assertSame(
            'An exception occurred while executing a query: SQLSTATE[23000]: Integrity constraint violation: 19'
            . ' some-database-failure',
            self::fetchJsonValue(
                'easy_batches',
                'metadata',
                '$._internal.process_batch_emergency[0].error_details.message'
            )
        );
    }

    public function testBatchSucceedsWhenAllItemsSucceed(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message'), new SomeMessage('another-message')]);

        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message', 'another-message']);
        self::assertBatchData(
            ['failed' => 0, 'processed' => 2, 'status' => 'succeeded', 'succeeded' => 2],
            (string) $batch->getId()
        );
        $items = self::getItemsData($batch);
        self::assertSame(['succeeded', 'succeeded'], \array_column($items, 'status'));
        self::assertSame([1, 1], \array_column($items, 'attempts'));
        self::assertSame(
            [
                ['class' => BatchItemCompletedEvent::class, 'id' => $items[0]['id']],
                ['class' => BatchItemCompletedEvent::class, 'id' => $items[1]['id']],
                ['class' => BatchCompletedEvent::class, 'id' => $batch->getId()],
            ],
            self::getService(BatchEventRecorder::class)->getEvents()
        );
    }

    public function testCurrentBatchObjectsAreAvailableOnlyWhileMessageIsHandled(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new BatchObjectsAwareMessage()]);

        self::consumeAsyncMessages();

        self::assertHandledMessages([(string) $batch->getId(), (string) self::getItemsData($batch)[0]['id']]);
        $message = self::getMessagesSentToTransport('async', BatchObjectsAwareMessage::class)[0];
        self::assertNull($message->getCurrentBatch());
        self::assertNull($message->getCurrentBatchItem());
    }

    public function testDependentItemIsCancelledWhenItsDependencyFails(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('failing-message', 1))
                ->setName('some-name'),
            new MessageWrapper(new SomeMessage('dependent-message'))
                ->setDependsOn('some-name'),
        ]);

        self::consumeAsyncMessages([RuntimeException::class]);

        self::assertHandledMessages(['failing-message']);
        self::assertSame('cancelled', self::getItemsData($batch)[1]['status']);
        self::assertBatchData(
            ['cancelled' => 1, 'failed' => 1, 'processed' => 2, 'status' => 'failed'],
            (string) $batch->getId()
        );
    }

    public function testDependentItemIsProcessedAfterItsDependency(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('dependent-message'))
                ->setDependsOn('some-name'),
            new MessageWrapper(new SomeMessage('some-message'))
                ->setName('some-name'),
        ]);

        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message', 'dependent-message']);
        self::assertSame(['succeeded', 'succeeded'], \array_column(self::getItemsData($batch), 'status'));
        self::assertBatchData(['status' => 'succeeded', 'succeeded' => 2], (string) $batch->getId());
    }

    public function testEncryptedMessageIsStoredEncryptedAndProcessed(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('some-secret-value'))
                ->setEncrypted(),
        ]);
        $storedMessage = (string) self::getItemsData($batch)[0]['message'];

        self::consumeAsyncMessages();

        self::assertStringStartsNotWith('v1:', $storedMessage);
        self::assertStringNotContainsString('some-secret-value', $storedMessage);
        self::assertHandledMessages(['some-secret-value']);
        self::assertBatchData(['status' => 'succeeded'], (string) $batch->getId());
    }

    public function testItemFailsWhenItsMessageHasNoHandler(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new UnhandledMessage()]);

        self::consumeAsyncMessages([[NoHandlerForMessageException::class => 0]]);

        self::assertBatchData(['failed' => 1, 'status' => 'failed'], (string) $batch->getId());
    }

    public function testItemIsCancelledWhenBatchIsCancelledBetweenMessages(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message'), new SomeMessage('another-message')]);
        self::consumeOneAsyncMessage();
        self::getConnection()->update('easy_batches', ['status' => 'cancelled'], ['id' => $batch->getId()]);

        self::consumeOneAsyncMessage();

        self::assertHandledMessages(['some-message']);
        self::assertSame('cancelled', self::getItemsData($batch)[1]['status']);
    }

    public function testItemIsCancelledWithoutProcessingWhenBatchIsCancelled(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        self::getConnection()->update('easy_batches', ['status' => 'cancelled'], ['id' => $batch->getId()]);

        self::consumeAsyncMessages();

        self::assertHandledMessages([]);
        self::assertSame('cancelled', self::getItemsData($batch)[0]['status']);
        self::assertSame(
            BatchCancelledException::class,
            self::fetchJsonValue('easy_batch_items', 'throwable', '$.class')
        );
    }

    /**
     * @param array<string, int|string> $itemData
     */
    #[DataProvider('provideNotProcessableItemData')]
    public function testItemIsNotProcessedAgain(array $itemData): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        self::getConnection()->update('easy_batch_items', $itemData, ['batch_id' => $batch->getId()]);

        self::consumeAsyncMessages();

        self::assertHandledMessages([]);
        self::assertSame($itemData['status'], self::getItemsData($batch)[0]['status']);
        self::assertCountOfMessagesSentToAsyncTransport(1);
    }

    public function testItemIsNotProcessedWhileItIsLocked(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        $lock = self::getService(LockerInterface::class)->createLock(
            'easy_batch_item_' . self::getItemsData($batch)[0]['id']
        );
        $lock->acquire();

        self::consumeAsyncMessages([ShouldRetryException::class]);

        self::assertHandledMessages([]);
        self::assertSame('pending', self::getItemsData($batch)[0]['status']);
    }

    public function testItemIsProcessedAgainWhenItFailsAndCannotBeSaved(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('failing-message', 1)]);
        self::failOnUpdate('easy_batch_items', "NEW.status = 'failed'");

        self::consumeAsyncMessages([[DriverException::class => null]]);

        self::assertHandledMessages(['failing-message', 'failing-message']);
        self::assertBatchData(['failed' => 0, 'status' => 'succeeded', 'succeeded' => 1], (string) $batch->getId());
    }

    public function testItemIsProcessedAgainWhenItFailsAndItsBatchCannotBeSaved(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('failing-message', 1))
                ->setMaxAttempts(2),
        ]);
        self::failOnUpdate('easy_batches', 'NEW.succeeded = 0');

        self::consumeAsyncMessages([[DriverException::class => null]]);

        self::assertHandledMessages(['failing-message', 'failing-message']);
        self::assertCountOfMessagesSentToAsyncTransport(0, ProcessBatchForBatchItemMessage::class);
        self::assertBatchData(['status' => 'succeeded', 'succeeded' => 1], (string) $batch->getId());
    }

    public function testItemIsRetriedUntilItSucceeds(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('failing-message', 1))
                ->setMaxAttempts(3),
        ]);

        self::consumeAsyncMessages([[RuntimeException::class => 0]]);

        self::assertHandledMessages(['failing-message', 'failing-message']);
        $item = self::getItemsData($batch)[0];
        self::assertSame(2, $item['attempts']);
        self::assertSame('succeeded', $item['status']);
        self::assertBatchData(
            ['failed' => 0, 'processed' => 1, 'status' => 'succeeded'],
            (string) $batch->getId()
        );
    }

    public function testItemWaitsForApproval(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('some-message'))
                ->setApprovalRequired(true),
        ]);

        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message']);
        $item = self::getItemsData($batch)[0];
        self::assertSame('succeeded_pending_approval', $item['status']);
        self::assertNotNull($item['finished_at']);
        self::assertNotNull($item['started_at']);
        self::assertBatchData(['processed' => 0, 'status' => 'processing'], (string) $batch->getId());
        self::assertSame([], self::getService(BatchEventRecorder::class)->getEvents());
    }

    public function testMessageGoesToFailureTransportWithoutRetryWhenItemDoesNotExist(): void
    {
        self::initDatabase();
        self::dispatchBatch([new SomeMessage('some-message')]);
        self::getConnection()->executeStatement('DELETE FROM easy_batch_items');

        self::consumeAsyncMessages([[UnrecoverableMessageHandlingException::class => 0]]);

        self::assertHandledMessages([]);
        self::assertCountOfMessagesSentToFailedTransport(1, SomeMessage::class);
    }

    public function testNestedBatchesSucceedTogetherWithParentBatch(): void
    {
        self::initDatabase();
        $deepBatch = new Batch()
            ->setItems([new SomeMessage('deep-message')]);
        $nestedBatch = new Batch()
            ->setItems([$deepBatch, new SomeMessage('nested-message')]);
        $batch = self::dispatchBatch([$nestedBatch, new SomeMessage('some-message')]);

        self::consumeAsyncMessages();

        self::assertHandledMessages(['deep-message', 'nested-message', 'some-message']);
        self::assertBatchData(
            ['processed' => 1, 'status' => 'succeeded', 'succeeded' => 1],
            (string) $deepBatch->getId()
        );
        self::assertBatchData(
            ['processed' => 2, 'status' => 'succeeded', 'succeeded' => 2],
            (string) $nestedBatch->getId()
        );
        self::assertBatchData(
            ['processed' => 2, 'status' => 'succeeded', 'succeeded' => 2],
            (string) $batch->getId()
        );
        self::assertSame(['succeeded', 'succeeded'], \array_column(self::getItemsData($batch), 'status'));
    }

    public function testProcessedItemIsSentInEmergencyMessageWhenItCannotBeSaved(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        self::failOnUpdate('easy_batch_items', "NEW.status = 'succeeded'");

        self::consumeOneAsyncMessage();

        self::assertHandledMessages(['some-message']);
        $messages = self::getMessagesSentToTransport('async', UpdateBatchItemMessage::class);
        self::assertCount(1, $messages);
        self::assertSame(self::getItemsData($batch)[0]['id'], $messages[0]->getBatchItemId());
        self::assertEqualsCanonicalizing(
            ['attempts', 'finished_at', 'started_at', 'status'],
            \array_keys($messages[0]->getData())
        );
        self::assertSame(1, $messages[0]->getData()['attempts']);
        self::assertStringContainsString(
            'some-database-failure',
            (string) ($messages[0]->getErrorDetails()['message'] ?? '')
        );
    }

    public function testProcessingTimeIsStored(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        Carbon::setTestNow('2025-01-02 03:04:05.678901 UTC');

        self::consumeAsyncMessages();

        $expectedData = [
            'started_at' => '2025-01-02 03:04:05.678901',
            'finished_at' => '2025-01-02 03:04:05.678901',
        ];
        self::assertSame($expectedData, \array_intersect_key(self::getItemsData($batch)[0], $expectedData));
        self::assertBatchData($expectedData, (string) $batch->getId());
    }

    /**
     * @see packages/EasyBatch/tests/Fixture/app/config/packages/no_handlers_allowed
     */
    public function testUnhandledItemFailsWhenBusAllowsNoHandlers(): void
    {
        self::bootKernel(['environment' => 'no_handlers_allowed']);
        self::initDatabase();
        $batch = self::dispatchBatch([new UnhandledMessage()]);

        self::consumeAsyncMessages([[BatchItemNotHandledException::class => 0]]);

        self::assertBatchData(['failed' => 1, 'status' => 'failed'], (string) $batch->getId());
        self::assertSame(
            BatchItemNotHandledException::class,
            self::fetchJsonValue('easy_batch_items', 'throwable', '$.class')
        );
    }

    private static function failOnUpdate(string $table, string $condition): void
    {
        self::getConnection()->executeStatement(\sprintf(
            "CREATE TRIGGER some_trigger BEFORE UPDATE ON %s WHEN %s
            BEGIN SELECT RAISE(ABORT, 'some-database-failure'); END",
            $table,
            $condition
        ));
    }
}
