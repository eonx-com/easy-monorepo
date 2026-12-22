<?php
declare(strict_types=1);

namespace EonX\EasyHttpClient\Tests\Application\Bundle;

use EonX\EasyHttpClient\Common\Event\HttpRequestSentEvent;
use EonX\EasyHttpClient\Common\HttpClient\WithEventsHttpClient;
use EonX\EasyHttpClient\Common\Listener\AwsMessagingRequestSanitizerListener;
use EonX\EasyHttpClient\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyTest\HttpClient\Factory\TestResponseFactory;
use EonX\EasyTest\HttpClient\Response\SimpleTestResponse;
use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId as EasyWebhookConfigServiceId;
use Symfony\Component\Config\Definition\Exception\InvalidTypeException;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Messenger\Bridge\AmazonSqs\Transport\AmazonSqsTransportFactory;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface as ContractsEventDispatcherInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class EasyHttpClientBundleTest extends AbstractApplicationTestCase
{
    public function testAwsMessagingRequestSanitizerListenerRunsBeforeListenersOfPriorityZero(): void
    {
        /** @var \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher */
        $eventDispatcher = self::getContainer()->get(EventDispatcherInterface::class);

        /** @var callable $listener */
        $listener = $eventDispatcher->getListeners(HttpRequestSentEvent::class)[0];

        self::assertInstanceOf(
            AwsMessagingRequestSanitizerListener::class,
            \is_array($listener) ? $listener[0] : $listener
        );
        self::assertGreaterThan(0, $eventDispatcher->getListenerPriority(HttpRequestSentEvent::class, $listener));
    }

    public function testBootKernelSucceedsWhenDecoratedServicesAreNotRegistered(): void
    {
        self::bootKernel(['environment' => 'decorated_services_not_registered']);

        self::assertFalse(self::getContainer()->has('http_client.transport'));
        self::assertFalse(self::getContainer()->has(EasyWebhookConfigServiceId::HttpClient->value));
        self::assertSame(
            AmazonSqsTransportFactory::class,
            self::getService('test.messenger.transport.sqs.factory')::class
        );
    }

    public function testBootKernelThrowsExceptionWhenEasyBugsnagBundleIsNotEnabled(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('EasyBugsnagBundle is not enabled.');

        self::bootKernel(['environment' => 'easy_bugsnag_bundle_not_enabled']);
    }

    public function testBootKernelThrowsExceptionWhenModifiersWhitelistIsInvalid(): void
    {
        $this->expectException(InvalidTypeException::class);
        $this->expectExceptionMessage(
            'Invalid type for path "easy_http_client.modifiers.whitelist.0". Expected "string", but got "int".'
        );

        self::bootKernel(['environment' => 'invalid_modifiers_whitelist']);
    }

    public function testDecorateEasyWebhookClient(): void
    {
        self::assertInstanceOf(
            WithEventsHttpClient::class,
            self::getContainer()->get(EasyWebhookConfigServiceId::HttpClient->value)
        );
    }

    public function testDefaultConfigDoesNotDecorateOtherClients(): void
    {
        self::bootKernel(['environment' => 'default_config']);
        TestResponseFactory::addResponse(new SimpleTestResponse('https://eonx.com/'));

        self::getService(HttpClientInterface::class)->request('GET', 'https://eonx.com/')
            ->getContent();

        /** @var \EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub $eventDispatcher */
        $eventDispatcher = self::getService(ContractsEventDispatcherInterface::class);
        self::assertCount(0, $eventDispatcher->getDispatchedEvents());
        self::assertNotInstanceOf(
            WithEventsHttpClient::class,
            self::getService(EasyWebhookConfigServiceId::HttpClient->value)
        );
        self::assertSame(
            AmazonSqsTransportFactory::class,
            self::getService('test.messenger.transport.sqs.factory')::class
        );
    }

    public function testOnlyAwsMessagingRequestSanitizerListenerIsRegisteredWhenIntegrationsAreDisabled(): void
    {
        $listeners = self::getService(EventDispatcherInterface::class)->getListeners(HttpRequestSentEvent::class);

        self::assertCount(1, $listeners);
    }
}
