<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\Dispatcher;

use EonX\EasyBatch\Common\Dispatcher\AsyncDispatcherInterface;
use EonX\EasyBatch\Common\Exception\BatchItemInvalidException;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;

final class AsyncDispatcherTest extends AbstractApplicationTestCase
{
    public function testDispatchItemThrowsExceptionWhenItemHasNoMessage(): void
    {
        $sut = self::getService(AsyncDispatcherInterface::class);
        $batchItem = new BatchItem()
            ->setId('some-batch-item-id');

        $this->expectException(BatchItemInvalidException::class);
        $this->expectExceptionMessage(
            'BatchItem "some-batch-item-id" is type of "message" but has no message set'
        );

        $sut->dispatchItem($batchItem);
    }

    public function testDispatchItemThrowsExceptionWhenItemIsNestedBatch(): void
    {
        $sut = self::getService(AsyncDispatcherInterface::class);
        $batchItem = new BatchItem()
            ->setId('some-batch-item-id')
            ->setType('nested_batch');

        $this->expectException(BatchItemInvalidException::class);
        $this->expectExceptionMessage(
            'BatchItem "some-batch-item-id" is not type of "message", "nested_batch" given'
        );

        $sut->dispatchItem($batchItem);
    }
}
