<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Application\Bundle;

use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Enum\WebhookStatus;
use EonX\EasyWebhook\Common\Factory\HttpClientFactory;
use EonX\EasyWebhook\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

final class EasyWebhookBundleTest extends AbstractApplicationTestCase
{
    /**
     * @see testHttpClientFactoryUsesConfig
     */
    public static function provideHttpClientConfig(): iterable
    {
        yield 'Defaults' => [
            'environment' => 'test',
            'expectedFactory' => new HttpClientFactory(
                blockPrivateNetworks: true,
                extraBlockedRanges: [],
                allowedRanges: [],
                requestLimitsEnabled: true,
                timeout: 10,
                maxDuration: 30,
                maxResponseBytes: 1048576,
                allowedHosts: []
            ),
        ];

        yield 'Custom' => [
            'environment' => 'test_custom_http_client',
            'expectedFactory' => new HttpClientFactory(
                blockPrivateNetworks: false,
                extraBlockedRanges: ['203.0.113.0/24'],
                allowedRanges: ['10.0.0.0/8'],
                requestLimitsEnabled: false,
                timeout: 11,
                maxDuration: 22,
                maxResponseBytes: 33,
                allowedHosts: ['some-host.example']
            ),
        ];
    }

    /**
     * @see testInvalidSsrfProtectionConfigIsRejected
     */
    public static function provideInvalidSsrfProtectionConfig(): iterable
    {
        yield 'Allowed hosts are not a list' => [
            'environment' => 'test_invalid_allowed_hosts',
            'expectedMessage' => 'The "easy_webhook.ssrf_protection.allowed_hosts" option must be a list of hostnames,'
                . ' or an env placeholder such as env(csv:VAR).',
        ];

        yield 'Allowed range is not blocked' => [
            'environment' => 'test_invalid_allowed_ranges',
            'expectedMessage' => 'SSRF "allowed_ranges" entry "203.0.113.5/32" does not match any blocked range',
        ];
    }

    /**
     * @see testWebhookIsSentWithConfiguredMethodAndHeaders
     */
    public static function provideWebhookConfig(): iterable
    {
        yield 'Defaults' => [
            'environment' => 'test',
            'expectedMethod' => 'POST',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
                'X-Webhook-Event' => 'some-event',
                'X-Webhook-Id' => 'some-webhook',
            ],
        ];

        yield 'Custom headers' => [
            'environment' => 'test_custom_headers',
            'expectedMethod' => 'PUT',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
                'X-Some-Event' => 'some-event',
                'X-Some-Id' => 'some-webhook',
                'X-Some-Signature' => 'b51dd0548cd0b856a4e9327af9fd1163f5c97adf627a2a1b978fa1a81cbcec49',
            ],
        ];

        yield 'Custom signer' => [
            'environment' => 'test_custom_signer',
            'expectedMethod' => 'POST',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
                'X-Webhook-Event' => 'some-event',
                'X-Webhook-Id' => 'some-webhook',
                'X-Webhook-Signature' => 'some-secret{"some-key":"some-value"}',
            ],
        ];

        yield 'Event and ID headers disabled' => [
            'environment' => 'test_headers_disabled',
            'expectedMethod' => 'POST',
            'expectedHeaders' => [
                'Content-Type' => 'application/json',
            ],
        ];
    }

    public function testFailedWebhookIsSentAgainSynchronouslyWhenAsyncIsDisabled(): void
    {
        self::bootKernel([
            'environment' => 'test_async_disabled',
        ]);
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks', responseCode: 500);
        self::arrangeHttpResponse(method: 'POST', url: 'https://some-url.example/webhooks');
        $webhook = Webhook::create('https://some-url.example/webhooks')->maxAttempt(3);

        $result = self::getWebhookClient()->sendWebhook($webhook);

        self::assertTrue($result->isSuccessful());
        self::assertSame(WebhookStatus::Success, $webhook->getStatus());
        self::assertSame(2, $webhook->getCurrentAttempt());
        self::assertCountOfMessagesSentToAsyncTransport(0);
    }

    #[DataProvider('provideHttpClientConfig')]
    public function testHttpClientFactoryUsesConfig(string $environment, HttpClientFactory $expectedFactory): void
    {
        self::bootKernel([
            'environment' => $environment,
        ]);

        $result = self::getService('test.http_client_factory');

        self::assertEquals($expectedFactory, $result);
    }

    #[DataProvider('provideInvalidSsrfProtectionConfig')]
    public function testInvalidSsrfProtectionConfigIsRejected(string $environment, string $expectedMessage): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($expectedMessage);

        self::bootKernel([
            'environment' => $environment,
        ]);
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request::METHOD_* $expectedMethod
     * @param array<string, string> $expectedHeaders
     */
    #[DataProvider('provideWebhookConfig')]
    public function testWebhookIsSentWithConfiguredMethodAndHeaders(
        string $environment,
        string $expectedMethod,
        array $expectedHeaders,
    ): void {
        self::bootKernel([
            'environment' => $environment,
        ]);
        self::arrangeHttpResponse(
            method: $expectedMethod,
            url: 'https://some-url.example/webhooks',
            json: [
                'some-key' => 'some-value',
            ],
            headers: $expectedHeaders
        );
        $webhook = Webhook::fromArray([
            'body' => [
                'some-key' => 'some-value',
            ],
            'event' => 'some-event',
            'id' => 'some-webhook',
            'send_now' => 1,
            'url' => 'https://some-url.example/webhooks',
        ]);

        $result = self::getWebhookClient()->sendWebhook($webhook);

        self::assertTrue($result->isSuccessful());
        self::assertEquals($expectedHeaders, $webhook->getHttpClientOptions()['headers'] ?? []);
    }
}
