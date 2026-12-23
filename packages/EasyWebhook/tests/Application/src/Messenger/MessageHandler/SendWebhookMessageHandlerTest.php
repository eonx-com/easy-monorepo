<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Messenger\MessageHandler;

use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Enum\WebhookStatus;
use EonX\EasyWebhook\Common\Store\StoreInterface;
use EonX\EasyWebhook\Messenger\Exception\UnrecoverableWebhookMessageException;
use EonX\EasyWebhook\Messenger\Message\SendWebhookMessage;
use EonX\EasyWebhook\Messenger\MessageHandler\SendWebhookMessageHandler;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;
use Symfony\Component\Messenger\MessageBusInterface;

final class SendWebhookMessageHandlerTest extends AbstractApplicationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel([
            'environment' => 'test_doctrine_store',
        ]);
        self::createDoctrineTables();
    }

    public function testItDoesNotRetryMessageWhenWebhookCannotBeRerun(): void
    {
        self::getService(StoreInterface::class)->store(
            Webhook::create('https://some-url.example/webhooks')
                ->id('some-webhook')
                ->status(WebhookStatus::Success)
        );
        self::getService(MessageBusInterface::class)->dispatch(new SendWebhookMessage('some-webhook'));

        self::consumeAsyncMessages([
            [
                UnrecoverableWebhookMessageException::class => 0,
            ],
        ]);

        self::assertCountOfMessagesSentToAsyncTransport(1);
    }

    public function testItSendsNothingWhenWebhookIsNotFound(): void
    {
        self::getService(MessageBusInterface::class)->dispatch(new SendWebhookMessage('some-unknown-webhook'));

        self::consumeAsyncMessages();

        $messages = self::getMessagesSentToTransport('async', SendWebhookMessage::class);
        self::assertCount(1, $messages);
        self::assertNull($messages[0]->getResult());
    }

    public function testItThrowsExceptionWithReasonWhenWebhookCannotBeRerun(): void
    {
        self::getService(StoreInterface::class)->store(
            Webhook::create('https://some-url.example/webhooks')
                ->id('some-webhook')
                ->status(WebhookStatus::Success)
        );
        $sut = self::getService(SendWebhookMessageHandler::class);

        $this->expectException(UnrecoverableWebhookMessageException::class);
        $this->expectExceptionMessage('Cannot re-run webhook "some-webhook"');

        $sut(new SendWebhookMessage('some-webhook'));
    }
}
