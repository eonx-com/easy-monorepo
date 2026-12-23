<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\MessageHandler;

use EonX\EasyBatch\Common\Exception\BatchItemNotFoundException;
use EonX\EasyBatch\Messenger\Message\UpdateBatchItemMessage;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

final class UpdateBatchItemMessageHandlerTest extends AbstractApplicationTestCase
{
    public function testMessageFailsWhenItemDoesNotExist(): void
    {
        self::initDatabase();
        self::getService(MessageBusInterface::class)->dispatch(new UpdateBatchItemMessage('some-item-id', []));

        self::consumeAsyncMessages([BatchItemNotFoundException::class]);

        self::assertCountOfMessagesSentToFailedTransport(1, UpdateBatchItemMessage::class);
    }
}
