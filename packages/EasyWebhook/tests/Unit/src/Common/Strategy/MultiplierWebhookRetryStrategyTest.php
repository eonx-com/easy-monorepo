<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Strategy;

use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Strategy\MultiplierWebhookRetryStrategy;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class MultiplierWebhookRetryStrategyTest extends AbstractUnitTestCase
{
    /**
     * @see testGetWaitingTimeIsTheSameForEachAttempt
     */
    public static function provideConstantStrategyData(): iterable
    {
        yield 'Default delay' => [new MultiplierWebhookRetryStrategy(), 1000];

        yield 'Custom delay' => [new MultiplierWebhookRetryStrategy(100), 100];

        yield 'Delay below the maximum' => [new MultiplierWebhookRetryStrategy(100, null, 101), 100];

        yield 'Delay above the maximum' => [new MultiplierWebhookRetryStrategy(100, 3.0, 99), 99];
    }

    public function testGetWaitingTimeIsMultipliedForEachAttempt(): void
    {
        $webhook = Webhook::create('https://some-url.example/webhooks');
        $strategy = new MultiplierWebhookRetryStrategy(100, 3.0);

        $firstWaitingTime = $strategy->getWaitingTime($webhook->currentAttempt(1));
        $secondWaitingTime = $strategy->getWaitingTime($webhook->currentAttempt(2));

        self::assertSame($firstWaitingTime * 3, $secondWaitingTime);
    }

    #[DataProvider('provideConstantStrategyData')]
    public function testGetWaitingTimeIsTheSameForEachAttempt(
        MultiplierWebhookRetryStrategy $strategy,
        int $expectedWaitingTime,
    ): void {
        $webhook = Webhook::create('https://some-url.example/webhooks');

        $firstWaitingTime = $strategy->getWaitingTime($webhook->currentAttempt(1));
        $secondWaitingTime = $strategy->getWaitingTime($webhook->currentAttempt(2));

        self::assertSame($expectedWaitingTime, $firstWaitingTime);
        self::assertSame($expectedWaitingTime, $secondWaitingTime);
    }
}
