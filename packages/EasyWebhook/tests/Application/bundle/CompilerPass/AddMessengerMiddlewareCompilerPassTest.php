<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Bundle\CompilerPass;

use EonX\EasyWebhook\Messenger\Message\SendWebhookMessage;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;

final class AddMessengerMiddlewareCompilerPassTest extends AbstractApplicationTestCase
{
    public function testContainerBuildsWhenBusHasPlainListOfMiddleware(): void
    {
        self::bootKernel([
            'environment' => 'test_custom_bus',
        ]);
        /** @var \Symfony\Component\Messenger\MessageBusInterface $bus */
        $bus = self::getService('test.custom_bus');
        $message = new SendWebhookMessage('some-webhook');

        $result = $bus->dispatch($message);

        self::assertSame($message, $result->getMessage());
        self::assertSame([], $result->all());
    }
}
