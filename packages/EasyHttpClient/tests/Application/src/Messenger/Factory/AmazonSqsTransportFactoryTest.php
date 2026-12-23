<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Application\Messenger\Factory;

use EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent;
use EonX\EasyHttpClient\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyHttpClient\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use Symfony\Component\Messenger\Envelope;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class AmazonSqsTransportFactoryTest extends AbstractApplicationTestCase
{
    public function testMessageIsSentToSqsWithDecoratedHttpClient(): void
    {
        self::bootKernel(['environment' => 'messenger_sqs']);
        TestResponseFactory::addResponse(new SimpleTestResponse(
            url: 'https://sqs.ap-southeast-2.amazonaws.com/',
            responseData: [
                'MessageId' => 'some-message-id',
            ]
        ));
        /** @var \Symfony\Component\Messenger\Transport\TransportInterface $transport */
        $transport = self::getService('test.messenger.transport.sqs');

        $transport->send(new Envelope(new SomeMessage()));

        /** @var \EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub $eventDispatcher */
        $eventDispatcher = self::getService(EventDispatcherInterface::class);
        $events = \array_values(\array_filter(
            \array_column($eventDispatcher->getDispatchedEvents(), 'event'),
            static fn(object $event): bool => $event instanceof HttpRequestSentEvent
        ));
        self::assertCount(1, $events);
        self::assertSame('POST', $events[0]->getRequestData()->getMethod());
        self::assertSame('https://sqs.ap-southeast-2.amazonaws.com/', $events[0]->getRequestData()->getUrl());
        self::assertSame(200, $events[0]->getResponseData()?->getStatusCode());
    }

    public function testSqsRequestIsLogged(): void
    {
        self::bootKernel(['environment' => 'messenger_sqs']);
        TestResponseFactory::addResponse(new SimpleTestResponse(
            url: 'https://sqs.ap-southeast-2.amazonaws.com/',
            responseData: [
                'MessageId' => 'some-message-id',
            ]
        ));
        /** @var \Symfony\Component\Messenger\Transport\TransportInterface $transport */
        $transport = self::getService('test.messenger.transport.sqs');

        $transport->send(new Envelope(new SomeMessage()));

        /** @var \EonX\EasyHttpClient\Tests\Stub\Logger\LoggerStub $logger */
        $logger = self::getService('logger');
        self::assertContains(
            'AsyncAws HTTP request sent: {method} {endpoint}',
            \array_column($logger->getRecords(), 'message')
        );
    }
}
