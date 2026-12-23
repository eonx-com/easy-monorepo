<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\Messenger\Listener;

use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\Common\ValueObject\RequestIdInfo;
use EonX\EasyRequestId\Messenger\Stamp\RequestIdStamp;
use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyRequestId\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyRequestId\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Worker;
use Symfony\Component\Uid\Uuid;

final class WorkerMessageReceivedListenerTest extends AbstractApplicationTestCase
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
        self::getContainer()->get(RequestIdProviderInterface::class)
            ->setResolver(
                static fn(): RequestIdInfo => new RequestIdInfo('other-correlation-id', 'other-request-id')
            );

        self::runWorker();

        $extra = self::getLogRecord(SomeMessageHandler::LOG_MESSAGE)->extra;
        self::assertSame('correlation-id', $extra['X-CORRELATION-ID'] ?? null);
        self::assertSame('request-id', $extra['X-REQUEST-ID'] ?? null);
    }

    public function testInvokeSucceedsWithFallbackIdsWhenMessageHasNoStamp(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);
        self::getContainer()->get('messenger.transport.async')
            ->send(new Envelope(new SomeMessage()));

        self::runWorker();

        $extra = self::getLogRecord(SomeMessageHandler::LOG_MESSAGE)->extra;
        self::assertIsString($extra['X-CORRELATION-ID'] ?? null);
        self::assertIsString($extra['X-REQUEST-ID'] ?? null);
        self::assertTrue(Uuid::isValid($extra['X-CORRELATION-ID']));
        self::assertTrue(Uuid::isValid($extra['X-REQUEST-ID']));
    }

    public function testInvokeSucceedsWithLastStamp(): void
    {
        self::bootKernel();
        self::getContainer()->get('messenger.transport.async')
            ->send(new Envelope(new SomeMessage(), [
                new RequestIdStamp('old-correlation-id', 'old-request-id'),
                new RequestIdStamp('correlation-id', 'request-id'),
            ]));

        self::runWorker();

        $extra = self::getLogRecord(SomeMessageHandler::LOG_MESSAGE)->extra;
        self::assertSame('correlation-id', $extra['X-CORRELATION-ID'] ?? null);
        self::assertSame('request-id', $extra['X-REQUEST-ID'] ?? null);
    }

    private static function runWorker(): void
    {
        $worker = new Worker(
            [
                'async' => self::getContainer()->get('messenger.transport.async'),
            ],
            self::getContainer()->get(MessageBusInterface::class),
            self::getContainer()->get(EventDispatcherInterface::class)
        );

        $worker->run();
    }
}
