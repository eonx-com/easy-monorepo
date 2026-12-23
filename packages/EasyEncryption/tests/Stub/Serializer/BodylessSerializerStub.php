<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Stub\Serializer;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\MessageDecodingFailedException;
use Symfony\Component\Messenger\Transport\Serialization\SerializerInterface;

final class BodylessSerializerStub implements SerializerInterface
{
    public function decode(array $encodedEnvelope): Envelope
    {
        throw new MessageDecodingFailedException('Not implemented in stub.');
    }

    public function encode(Envelope $envelope): array
    {
        /** @var array{body: string} $encodedEnvelope */
        $encodedEnvelope = \json_decode('{"headers": {}}', true);

        return $encodedEnvelope;
    }
}
