<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Bundle;

use EonX\EasyAsync\Messenger\Decoder\JsonMessageBodyDecoder;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;

final class EasyAsyncBundleConfigTest extends AbstractUnitTestCase
{
    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/all_middleware_disabled
     */
    public function testBusHandlesMessageWhenEachMiddlewareIsDisabled(): void
    {
        self::bootKernel(['environment' => 'all_middleware_disabled']);
        self::dispatchMessages(new SomeMessage());
        self::getEntityManager()->close();

        self::consumeMessages(limit: 1);

        self::assertSame(1, self::getService(SomeMessageHandler::class)->getHandledCount());
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/invalid_max_idle_time
     */
    public function testContainerIsNotBuiltWithInvalidMaxIdleTime(): void
    {
        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage('"easy_async.doctrine.close_persistent_connections.max_idle_time"');

        self::bootKernel(['environment' => 'invalid_max_idle_time']);
    }

    public function testMaxIdleTimeIsTenSecondsByDefault(): void
    {
        self::bootKernel();

        $result = self::getContainer()->getParameter('easy_async.doctrine_close_persistent_connections_max_idle_time');

        self::assertSame(10.0, $result);
    }

    public function testMessageBodyDecoderIsJsonDecoder(): void
    {
        self::bootKernel();

        $result = self::getService('test.message_body_decoder');

        self::assertInstanceOf(JsonMessageBodyDecoder::class, $result);
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/different_limits
     */
    public function testMessagesLimitIsReachedWhenTimeLimitIsNotReached(): void
    {
        self::bootKernel(['environment' => 'different_limits']);
        self::dispatchMessages(new SomeMessage(), new SomeMessage(), new SomeMessage());

        self::consumeMessages();

        self::assertSame(2, self::getService(SomeMessageHandler::class)->getHandledCount());
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/wide_limits
     */
    public function testWorkerLimitsAreTakenFromRange(): void
    {
        self::bootKernel(['environment' => 'wide_limits']);
        self::dispatchMessages(new SomeMessage());

        self::consumeMessages(timeLimit: 1);

        self::assertSame([], self::getAsyncLogMessages());
    }
}
