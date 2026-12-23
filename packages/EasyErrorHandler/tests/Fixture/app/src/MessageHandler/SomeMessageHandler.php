<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Fixture\App\MessageHandler;

use EonX\EasyErrorHandler\Tests\Fixture\App\Message\SomeMessage;
use RuntimeException;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class SomeMessageHandler
{
    public function __invoke(SomeMessage $message): never
    {
        throw new RuntimeException('Some handler failure');
    }
}
