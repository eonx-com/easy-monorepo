<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Subscriber;

use EonX\EasyAsync\Common\Exception\InvalidArgumentException;
use EonX\EasyAsync\Messenger\Subscriber\StopWorkerOnTimeLimitSubscriber;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;

/**
 * @see packages/EasyAsync/tests/Fixture/app/config/packages/one_second_time_limit
 */
final class StopWorkerOnTimeLimitSubscriberTest extends AbstractUnitTestCase
{
    public function testConstructorThrowsExceptionWhenMaxIsLessThanMin(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be less than or equal to argument');

        new StopWorkerOnTimeLimitSubscriber(2, 1);
    }

    public function testWorkerStopsAfterTimeLimit(): void
    {
        self::bootKernel(['environment' => 'one_second_time_limit']);
        $startTime = \microtime(true);

        self::consumeMessages();

        self::assertGreaterThanOrEqual(1.0, \microtime(true) - $startTime);
        self::assertSame(['Worker stopped due to time limit of {timeLimit}s exceeded'], self::getAsyncLogMessages());
        self::assertLoggerHasInfo('Worker stopped due to time limit of {timeLimit}s exceeded', ['timeLimit' => 1]);
    }
}
