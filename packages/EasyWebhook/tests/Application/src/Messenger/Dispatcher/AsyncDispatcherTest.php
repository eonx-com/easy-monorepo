<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Messenger\Dispatcher;

use EonX\EasyWebhook\Common\Dispatcher\AsyncDispatcherInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Messenger\Message\SendWebhookMessage;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;

final class AsyncDispatcherTest extends AbstractApplicationTestCase
{
    public function testDispatchSendsMessageForWebhookWithId(): void
    {
        $sut = self::getAsyncDispatcher();

        $sut->dispatch(Webhook::create('https://some-url.example/webhooks')->id('some-webhook'));

        $messages = self::getMessagesSentToTransport('async', SendWebhookMessage::class);
        self::assertCount(1, $messages);
        self::assertSame('some-webhook', $messages[0]->getWebhookId());
    }

    public function testDispatchSkipsWebhookWithoutId(): void
    {
        $sut = self::getAsyncDispatcher();

        $sut->dispatch(Webhook::create('https://some-url.example/webhooks'));

        self::assertCountOfMessagesSentToAsyncTransport(0);
    }

    private static function getAsyncDispatcher(): AsyncDispatcherInterface
    {
        /** @var \EonX\EasyWebhook\Common\Dispatcher\AsyncDispatcherInterface $dispatcher */
        $dispatcher = self::getService('test.async_dispatcher');

        return $dispatcher;
    }
}
