<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\App\MessageHandler;

use EonX\EasyRequestId\Tests\Fixture\App\Message\SomeMessage;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SomeMessageHandler
{
    public const string LOG_MESSAGE = 'Some message is handled.';

    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function __invoke(SomeMessage $message): void
    {
        $this->logger->info(self::LOG_MESSAGE);
    }
}
