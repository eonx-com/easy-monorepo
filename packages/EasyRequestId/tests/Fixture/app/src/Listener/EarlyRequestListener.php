<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\App\Listener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

#[AsEventListener(priority: 9999)]
final readonly class EarlyRequestListener
{
    public const string LOG_MESSAGE = 'Some request is received.';

    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function __invoke(RequestEvent $event): void
    {
        $this->logger->info(self::LOG_MESSAGE);
    }
}
