<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Fixture\App\Listener;

use EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent;
use LogicException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class SentRequestListener
{
    private ?array $headers = null;

    public function __invoke(HttpRequestSentEvent $event): void
    {
        $this->headers = $event->getRequestData()
            ->getOptions()['headers'] ?? [];
    }

    public function getHeaders(): array
    {
        return $this->headers ?? throw new LogicException('No HTTP request is sent.');
    }
}
