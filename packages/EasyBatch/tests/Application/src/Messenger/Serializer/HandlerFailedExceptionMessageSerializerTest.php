<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Application\Messenger\Serializer;

use EonX\EasyBatch\Bundle\Enum\ConfigServiceId;
use EonX\EasyBatch\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyBatch\Tests\Fixture\App\Message\SomeMessage;
use RuntimeException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Stamp\AckStamp;
use Symfony\Component\Messenger\Stamp\BusNameStamp;
use Throwable;

final class HandlerFailedExceptionMessageSerializerTest extends AbstractApplicationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \ini_set('zend.exception_ignore_args', '1');
    }

    protected function tearDown(): void
    {
        \ini_restore('zend.exception_ignore_args');

        parent::tearDown();
    }

    public function testAckStampIsRemovedFromHandlerFailedException(): void
    {
        /** @var \EonX\EasyBatch\Common\Serializer\MessageSerializerInterface $sut */
        $sut = self::getService(ConfigServiceId::BatchMessageSerializer->value);
        $envelope = new Envelope(new SomeMessage('some-message'), [
            new AckStamp(static fn(): null => null),
            new BusNameStamp('some-bus'),
        ]);

        /** @var \Symfony\Component\Messenger\Exception\HandlerFailedException $result */
        $result = $sut->unserialize(
            $sut->serialize(new HandlerFailedException($envelope, [new RuntimeException('some-error')]))
        );

        self::assertSame([BusNameStamp::class], \array_keys($result->getEnvelope()->all()));
        self::assertEquals(new SomeMessage('some-message'), $result->getEnvelope()->getMessage());
        self::assertSame(
            ['some-error'],
            \array_values(\array_map(
                static fn(Throwable $throwable): string => $throwable->getMessage(),
                $result->getWrappedExceptions()
            ))
        );
    }
}
