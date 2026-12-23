<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\EasyWebhook\Listener;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Entity\WebhookResult;
use EonX\EasyWebhook\Common\Event\FinalFailedWebhookEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Throwable;

final class FinalFailedWebhookListenerTest extends AbstractApplicationTestCase
{
    /**
     * @see testInvoke
     */
    public static function provideInvokeData(): iterable
    {
        yield 'With throwable' => [
            'throwable' => new RuntimeException('Some webhook failure'),
            'expectedMessages' => ['Some webhook failure'],
        ];

        yield 'Without throwable' => [
            'throwable' => null,
            'expectedMessages' => [],
        ];
    }

    #[DataProvider('provideInvokeData')]
    public function testInvoke(?Throwable $throwable, array $expectedMessages): void
    {
        self::bootKernel(['environment' => 'with_easy_webhook']);
        $event = new FinalFailedWebhookEvent(new WebhookResult(new Webhook(), null, $throwable));

        self::getService(EventDispatcherInterface::class)->dispatch($event);

        self::assertSame(
            $expectedMessages,
            \array_column(self::getLogger()->getErrorHandlerRecords(), 'message')
        );
    }
}
