<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\MessageHandler;

use Carbon\Carbon;
use EonX\EasyBatch\Messenger\Message\ProcessBatchForBatchItemMessage;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\BatchEventRecorder;
use Symfony\Component\Messenger\MessageBusInterface;

final class ProcessBatchForBatchItemMessageHandlerTest extends AbstractApplicationTestCase
{
    public function testBatchCompletedByAnotherWorkerIsNotProcessedAgain(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message')]);
        self::getConnection()->executeStatement("UPDATE easy_batch_items SET status = 'succeeded'");
        self::getConnection()->executeStatement("UPDATE easy_batches SET processed = 1, status = 'succeeded'");
        $itemId = (string) self::getItemsData($batch)[0]['id'];

        self::getService(MessageBusInterface::class)->dispatch(new ProcessBatchForBatchItemMessage($itemId));
        self::consumeAsyncMessages();

        self::assertBatchData(
            ['metadata' => null, 'processed' => 1, 'status' => 'succeeded'],
            (string) $batch->getId()
        );
        self::assertSame([], self::getService(BatchEventRecorder::class)->getEvents());
    }

    public function testMetadataOfBatchIsKept(): void
    {
        self::initDatabase();
        $batch = self::dispatchBatch([new SomeMessage('some-message'), new SomeMessage('another-message')]);
        self::getConnection()->update(
            'easy_batches',
            ['metadata' => '{"some-key":"some-value"}'],
            ['id' => $batch->getId()]
        );
        self::getConnection()->executeStatement("UPDATE easy_batch_items SET status = 'succeeded'");

        Carbon::setTestNow('2025-01-02 03:04:05.678901 UTC');

        foreach (self::getItemsData($batch) as $item) {
            self::getService(MessageBusInterface::class)->dispatch(
                new ProcessBatchForBatchItemMessage((string) $item['id'], ['message' => 'some-error'])
            );
        }
        self::consumeAsyncMessages();

        self::assertSame('some-value', self::fetchJsonValue('easy_batches', 'metadata', '$.some-key'));
        foreach ([0, 1] as $index) {
            self::assertSame(
                '{"error_details":{"message":"some-error"},"triggered_at":"2025-01-02 03:04:05.678901"}',
                self::fetchJsonValue(
                    'easy_batches',
                    'metadata',
                    \sprintf('$._internal.process_batch_emergency[%d]', $index)
                )
            );
        }
        self::assertBatchData(['processed' => 2, 'status' => 'succeeded'], (string) $batch->getId());
    }
}
