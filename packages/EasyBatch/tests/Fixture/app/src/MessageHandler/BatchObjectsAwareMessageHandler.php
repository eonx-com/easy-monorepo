<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\MessageHandler;

use EonX\EasyBatch\Tests\Fixture\App\Message\BatchObjectsAwareMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\MessageRecorder;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class BatchObjectsAwareMessageHandler
{
    public function __construct(
        private MessageRecorder $messageRecorder,
    ) {}

    public function __invoke(BatchObjectsAwareMessage $message): void
    {
        $this->messageRecorder->record((string) $message->getCurrentBatch()?->getId());
        $this->messageRecorder->record((string) $message->getCurrentBatchItem()?->getId());
    }
}
