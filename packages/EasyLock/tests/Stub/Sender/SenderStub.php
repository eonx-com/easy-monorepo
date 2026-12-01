<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Stub\Sender;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;

final class SenderStub implements SenderInterface
{
    /**
     * @var \Symfony\Component\Messenger\Envelope[]
     */
    private array $sentEnvelopes = [];

    /**
     * @return \Symfony\Component\Messenger\Envelope[]
     */
    public function getSentEnvelopes(): array
    {
        return $this->sentEnvelopes;
    }

    public function send(Envelope $envelope): Envelope
    {
        $this->sentEnvelopes[] = $envelope;

        return $envelope;
    }
}
