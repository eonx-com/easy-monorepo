<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Messenger\Listener;

use EonX\EasyErrorHandler\Common\Resolver\ErrorDetailsResolverInterface;
use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyErrorHandler\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyErrorHandler\Tests\Stub\Exception\BaseExceptionStub;
use RuntimeException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\MessageBusInterface;

final class WorkerMessageFailedListenerTest extends AbstractApplicationTestCase
{
    public function testInvokeReportsOnlyFinalFailure(): void
    {
        self::bootKernel(['environment' => 'messenger']);
        self::getService(MessageBusInterface::class)->dispatch(new SomeMessage());

        self::consumeMessage();
        $recordsAfterFirstAttempt = self::getLogger()->getErrorHandlerRecords();
        self::consumeMessage();

        $records = self::getLogger()->getErrorHandlerRecords();
        self::assertSame([], $recordsAfterFirstAttempt);
        self::assertCount(1, $records);
        self::assertSame('Some handler failure', $records[0]['message']);
        self::assertSame(RuntimeException::class, $records[0]['context']['exception']['class']);
    }

    public function testInvokeResetsInternalMessages(): void
    {
        self::bootKernel(['environment' => 'translate_internal_messages']);
        $throwable = new BaseExceptionStub('some.exception_message')
            ->setMessageParams(['%param%' => 'some-old-param']);
        self::getService(ErrorDetailsResolverInterface::class)->resolveInternalMessage($throwable);
        $throwable->setMessageParams(['%param%' => 'some-new-param']);

        self::getService(EventDispatcherInterface::class)
            ->dispatch(new WorkerMessageFailedEvent(new Envelope(new SomeMessage()), 'some-receiver', $throwable));

        self::assertSame(
            ['Un message interne avec some-new-param'],
            \array_column(self::getLogger()->getErrorHandlerRecords(), 'message')
        );
    }

    private static function consumeMessage(): void
    {
        self::executeCommand('messenger:consume', [
            'receivers' => ['async'],
            '--limit' => 1,
            '--no-reset' => null,
            '--time-limit' => 5,
        ]);
    }
}
