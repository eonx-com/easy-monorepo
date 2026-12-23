<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\Middleware;

use Carbon\Carbon;
use EonX\EasyBatch\Common\Event\BatchCompletedEvent;
use EonX\EasyBatch\Common\ValueObject\Batch;
use EonX\EasyBatch\Common\ValueObject\MessageWrapper;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\BatchEventRecorder;
use Symfony\Component\Messenger\MessageBusInterface;

final class DispatchBatchMiddlewareTest extends AbstractApplicationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::initDatabase();
    }

    public function testBatchIsStoredAndItsItemsAreSentToTransport(): void
    {
        $batch = self::dispatchBatch([new SomeMessage('some-message'), new SomeMessage('another-message')]);

        self::assertBatchData(['processed' => 0, 'status' => 'pending', 'total' => 2], (string) $batch->getId());
        self::assertSame(['pending', 'pending'], \array_column(self::getItemsData($batch), 'status'));
        self::assertCountOfMessagesSentToAsyncTransport(2);
        self::assertCountOfMessagesSentToAsyncTransport(2, SomeMessage::class);
    }

    public function testBatchWithoutItemsSucceedsImmediately(): void
    {
        Carbon::setTestNow('2025-01-02 03:04:05.678901 UTC');

        $batch = self::dispatchBatch([]);

        self::assertBatchData(
            [
                'finished_at' => '2025-01-02 03:04:05.678901',
                'started_at' => '2025-01-02 03:04:05.678901',
                'status' => 'succeeded',
                'total' => 0,
            ],
            (string) $batch->getId()
        );
        self::assertCountOfMessagesSentToAsyncTransport(0);
        self::assertSame(
            [
                ['class' => BatchCompletedEvent::class, 'id' => $batch->getId()],
            ],
            self::getService(BatchEventRecorder::class)->getEvents()
        );
    }

    public function testItemsOfNestedBatchAreSentToTransport(): void
    {
        $nestedBatch = new Batch()
            ->setItems([new SomeMessage('nested-message')]);

        $batch = self::dispatchBatch([$nestedBatch, new SomeMessage('some-message')]);

        self::assertSame(['nested_batch', 'message'], \array_column(self::getItemsData($batch), 'type'));
        self::assertBatchData(
            ['parent_batch_item_id' => self::getItemsData($batch)[0]['id'], 'total' => 1],
            (string) $nestedBatch->getId()
        );
        self::assertCountOfMessagesSentToAsyncTransport(2, SomeMessage::class);
    }

    public function testItemsWithDependencyAreNotSentToTransport(): void
    {
        $batch = self::dispatchBatch([
            new MessageWrapper(new SomeMessage('some-message'))
                ->setName('some-name'),
            new MessageWrapper(new SomeMessage('dependent-message'))
                ->setDependsOn('some-name'),
        ]);

        self::assertSame(['pending', 'created'], \array_column(self::getItemsData($batch), 'status'));
        self::assertEquals([new SomeMessage('some-message')], self::getMessagesSentToTransport('async'));
    }

    public function testMessageThatIsNotBatchIsSentToTransport(): void
    {
        self::getService(MessageBusInterface::class)->dispatch(new SomeMessage('some-message'));

        self::consumeAsyncMessages();

        self::assertHandledMessages(['some-message']);
        self::assertSame(0, self::getConnection()->fetchOne('SELECT COUNT(*) FROM easy_batches'));
    }
}
