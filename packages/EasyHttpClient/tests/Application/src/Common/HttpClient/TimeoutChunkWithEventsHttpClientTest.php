<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Application\Common\HttpClient;

use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface as EasyEventDispatcherInterface;
use EonX\EasyHttpClient\Common\HttpClient\WithEventsHttpClient;
use EonX\EasyHttpClient\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use ReflectionClass;
use ReflectionProperty;
use Symfony\Component\HttpClient\Chunk\ErrorChunk;
use Symfony\Component\HttpClient\Exception\TimeoutException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\AsyncContext;
use Symfony\Component\HttpClient\Response\AsyncResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class TimeoutChunkWithEventsHttpClientTest extends AbstractApplicationTestCase
{
    public function testPassThruYieldsOnlyTimeoutChunkAndDoesNotDispatchAnyEvent(): void
    {
        TestResponseFactory::addResponse(new SimpleTestResponse('https://eonx.com/'));
        $response = self::getService(HttpClientInterface::class)->request('GET', 'https://eonx.com/');
        /** @var \Closure $passThru */
        $passThru = new ReflectionProperty(AsyncResponse::class, 'passthru')->getValue($response);
        $asyncContext = new ReflectionClass(AsyncContext::class)->newInstanceWithoutConstructor();
        $timeoutChunk = new ErrorChunk(0, 'some-timeout');

        $chunks = \iterator_to_array($passThru($timeoutChunk, $asyncContext), false);

        self::assertSame([$timeoutChunk], $chunks);
        /** @var \EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub $eventDispatcher */
        $eventDispatcher = self::getService(EventDispatcherInterface::class);
        self::assertCount(0, $eventDispatcher->getDispatchedEvents());
    }

    public function testTimeoutOfOneRequestDoesNotAffectNextRequest(): void
    {
        $sut = new WithEventsHttpClient(
            self::getService(EasyEventDispatcherInterface::class),
            new MockHttpClient([new MockResponse(['', 'some-content']), new MockResponse('some-content')])
        );
        $timedOutResponse = $sut->request('GET', 'https://eonx.com/timeout');

        try {
            $timedOutResponse->getContent();
            self::fail('The timeout exception was not thrown.');
        } catch (TimeoutException) {
        }
        $timedOutResponse->cancel();

        $sut->request('GET', 'https://eonx.com/cancelled')
            ->cancel();

        /** @var \EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub $eventDispatcher */
        $eventDispatcher = self::getService(EventDispatcherInterface::class);
        self::assertCount(1, $eventDispatcher->getDispatchedEvents());
        /** @var \EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent $event */
        $event = $eventDispatcher->getDispatchedEvents()[0]['event'];
        self::assertSame('https://eonx.com/timeout', $event->getRequestData()->getUrl());
    }
}
