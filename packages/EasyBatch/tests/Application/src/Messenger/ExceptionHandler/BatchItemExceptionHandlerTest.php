<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\ExceptionHandler;

use EonX\EasyBatch\Common\Exception\BatchItemSavedButBatchNotProcessedException;
use EonX\EasyBatch\Common\ValueObject\BatchItem;
use EonX\EasyBatch\Messenger\ExceptionHandler\BatchItemExceptionHandler;
use EonX\EasyBatch\Messenger\Message\ProcessBatchForBatchItemMessage;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Exception\CustomEmergencyException;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use RuntimeException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\NoHandlerForMessageException;

final class BatchItemExceptionHandlerTest extends AbstractApplicationTestCase
{
    public function testEmergencyMessageIsNotSentForCustomEmergencyException(): void
    {
        $sut = self::getService(BatchItemExceptionHandler::class);
        $envelope = new Envelope(new SomeMessage('some-message'));

        $result = $sut->handleException(new CustomEmergencyException(), $envelope);

        self::assertSame($envelope, $result);
        self::assertCountOfMessagesSentToAsyncTransport(0);
    }

    public function testEmergencyMessageIsSentToAsyncTransportWhenMessageWasNotReceived(): void
    {
        $sut = self::getService(BatchItemExceptionHandler::class);
        $batchItem = new BatchItem()
            ->setId('some-batch-item-id');

        $sut->handleException(
            new BatchItemSavedButBatchNotProcessedException($batchItem, new RuntimeException('some-error')),
            new Envelope(new SomeMessage('some-message'))
        );

        $messages = self::getMessagesSentToTransport('async', ProcessBatchForBatchItemMessage::class);
        self::assertCount(1, $messages);
        self::assertSame('some-batch-item-id', $messages[0]->getBatchItemId());
        self::assertSame('some-error', $messages[0]->getErrorDetails()['message'] ?? null);
    }

    public function testExceptionIsWrappedInHandlerFailedException(): void
    {
        $sut = self::getService(BatchItemExceptionHandler::class);
        $envelope = new Envelope(new SomeMessage('some-message'));
        $exception = new RuntimeException('some-error');
        $thrownException = null;

        try {
            $sut->handleException($exception, $envelope);
        } catch (HandlerFailedException $handlerFailedException) {
            $thrownException = $handlerFailedException;
        }

        self::assertSame([$exception], \array_values($thrownException?->getWrappedExceptions() ?? []));
        self::assertSame($envelope, $thrownException?->getEnvelope());
    }

    public function testMessengerExceptionIsNotWrapped(): void
    {
        $sut = self::getService(BatchItemExceptionHandler::class);
        $exception = new NoHandlerForMessageException('some-error');
        $thrownException = null;

        try {
            $sut->handleException($exception, new Envelope(new SomeMessage('some-message')));
        } catch (ExceptionInterface $messengerException) {
            $thrownException = $messengerException;
        }

        self::assertSame($exception, $thrownException);
    }
}
