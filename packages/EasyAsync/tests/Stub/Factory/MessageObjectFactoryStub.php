<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Stub\Factory;

use EonX\EasyAsync\Messenger\Envelope\QueueEnvelopeInterface;
use EonX\EasyAsync\Messenger\Factory\MessageObjectFactoryInterface;
use RuntimeException;
use stdClass;

final readonly class MessageObjectFactoryStub implements MessageObjectFactoryInterface
{
    public function createMessage(QueueEnvelopeInterface $envelope): object
    {
        $body = $envelope->getBody();

        if ($body === null) {
            throw new RuntimeException('Some unsupported body');
        }

        $message = new stdClass();
        $message->body = $body;
        $message->headers = $envelope->getHeaders();
        $message->originalBody = $envelope->getOriginalBody();
        $message->type = $envelope->getHeader('type', 'some-default-type');

        return $message;
    }
}
