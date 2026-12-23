<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Fixture\App\MessageHandler;

use Bugsnag\Client;
use EonX\EasyBugsnag\Tests\Fixture\App\Message\SomeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SomeMessageHandler
{
    public function __construct(
        private Client $client,
    ) {}

    public function __invoke(SomeMessage $message): void
    {
        $this->client->notifyError('Some error', $message->getName());
    }
}
