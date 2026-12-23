<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\MessageHandler;

use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyBatch\Tests\Fixture\App\Recorder\MessageRecorder;
use RuntimeException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SomeMessageHandler
{
    public function __construct(
        private MessageRecorder $messageRecorder,
    ) {}

    public function __invoke(SomeMessage $message): void
    {
        $this->messageRecorder->record($message->getValue());

        if ($this->messageRecorder->countRecords($message->getValue()) <= $message->getFailuresCount()) {
            throw new RuntimeException(\sprintf('Message "%s" failed.', $message->getValue()));
        }
    }
}
