<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\MessageHandler;

use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SomeMessageHandler
{
    private int $handledCount = 0;

    public function __invoke(SomeMessage $message): void
    {
        $this->handledCount++;
    }

    public function getHandledCount(): int
    {
        return $this->handledCount;
    }
}
