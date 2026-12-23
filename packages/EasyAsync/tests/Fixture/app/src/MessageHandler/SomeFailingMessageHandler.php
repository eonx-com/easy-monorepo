<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\MessageHandler;

use EonX\EasyAsync\Tests\Fixture\App\Message\SomeFailingMessage;
use RuntimeException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SomeFailingMessageHandler
{
    public function __invoke(SomeFailingMessage $message): never
    {
        throw new RuntimeException('Some handler failure');
    }
}
