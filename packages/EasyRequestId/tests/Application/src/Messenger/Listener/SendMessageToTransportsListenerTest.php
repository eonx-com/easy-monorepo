<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Messenger\Listener;

use EonX\EasyRequestId\Messenger\Stamp\RequestIdStamp;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyRequestId\Tests\Fixture\App\Message\SomeMessage;
use Symfony\Component\Messenger\MessageBusInterface;

final class SendMessageToTransportsListenerTest extends AbstractApplicationTestCase
{
    public function testInvokeSucceeds(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::getContainer()->get(MessageBusInterface::class)
            ->dispatch(new SomeMessage());

        /** @var \Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport $transport */
        $transport = self::getContainer()->get('messenger.transport.async');
        self::assertCount(1, $transport->getSent());
        $envelope = $transport->getSent()[0];
        $stamp = $envelope->last(RequestIdStamp::class);
        self::assertSame('correlation-id', $stamp?->getCorrelationId());
        self::assertSame('request-id', $stamp->getRequestId());
    }
}
