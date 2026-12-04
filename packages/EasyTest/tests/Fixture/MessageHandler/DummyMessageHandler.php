<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\MessageHandler;

use EonX\EasyTest\Tests\Fixture\Message\DummyMessage;
use EonX\EasyTest\Tests\Fixture\Message\FailingDummyMessage;
use RuntimeException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final class DummyMessageHandler
{
    #[AsMessageHandler]
    public function handleDummyMessage(DummyMessage $message): void
    {
        // No body needed
    }

    #[AsMessageHandler]
    public function handleFailingDummyMessage(FailingDummyMessage $message): never
    {
        throw new RuntimeException('Failing dummy message');
    }
}
