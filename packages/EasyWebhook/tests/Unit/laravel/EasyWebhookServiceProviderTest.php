<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Laravel;

use EonX\EasyWebhook\Bundle\Enum\ConfigServiceId;
use EonX\EasyWebhook\Common\Client\WebhookClientInterface;
use EonX\EasyWebhook\Common\Entity\Webhook;
use EonX\EasyWebhook\Common\Exception\InvalidWebhookSecretException;
use EonX\EasyWebhook\Common\Exception\WebhookHttpClientOptionNotAllowedException;
use EonX\EasyWebhook\Common\HttpClient\AllowedHostsHttpClient;
use EonX\EasyWebhook\Common\Middleware\SendWebhookMiddleware;
use EonX\EasyWebhook\Common\Signer\HmacSha256WebhookSigner;
use EonX\EasyWebhook\Common\Signer\Rs256WebhookSigner;
use EonX\EasyWebhook\Common\Signer\WebhookSignerInterface;
use EonX\EasyWebhook\Common\Stack\Stack;
use EonX\EasyWebhook\Laravel\EasyWebhookServiceProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class EasyWebhookServiceProviderTest extends AbstractLaravelTestCase
{
    /**
     * @see testSendWebhookMiddlewareFollowsSsrfProtectionConfig
     */
    public static function provideSendWebhookMiddlewareData(): iterable
    {
        yield 'SSRF protection enabled by default' => [null, WebhookHttpClientOptionNotAllowedException::class, 0];

        yield 'SSRF protection disabled' => [
            [
                'easy-webhook.ssrf_protection.enabled' => false,
            ],
            'null',
            1,
        ];
    }

    public function testConfigDefaultSignerIsHmacSha256(): void
    {
        $this->getApplication();

        $result = \config('easy-webhook.signature.signer');

        self::assertSame(HmacSha256WebhookSigner::class, $result);
    }

    public function testDefaultSignatureSecretIsAcceptedWhenSignatureIsDisabled(): void
    {
        $app = $this->getApplication();

        self::assertSame(
            EasyWebhookServiceProvider::DEFAULT_SIGNATURE_SECRET,
            \config('easy-webhook.signature.secret')
        );
        self::assertInstanceOf(WebhookClientInterface::class, $app->make(WebhookClientInterface::class));
    }

    public function testDefaultSignatureSecretIsRejectedWhenSignatureIsEnabled(): void
    {
        $this->expectException(InvalidWebhookSecretException::class);
        $this->expectExceptionMessage(
            'Set your own value in the "easy-webhook.signature.secret" config, '
            . 'or null when every webhook has its own secret.'
        );

        $this->getApplication(null, [
            'easy-webhook.signature.enabled' => true,
            'easy-webhook.signature.secret' => EasyWebhookServiceProvider::DEFAULT_SIGNATURE_SECRET,
        ]);
    }

    public function testDefaultSignerIsHmacSha256(): void
    {
        $app = $this->getApplication(null, [
            'easy-webhook.signature.enabled' => true,
            'easy-webhook.signature.secret' => 'own-secret',
        ]);

        $result = $app->make(WebhookSignerInterface::class);

        self::assertInstanceOf(HmacSha256WebhookSigner::class, $result);
    }

    #[IgnoreDeprecations]
    public function testDeprecatedSignerTriggersDeprecation(): void
    {
        $this->expectUserDeprecationMessage(\sprintf(
            'Since eonx-com/easy-webhook 7.2: The "%s" signer is deprecated, use "%s" instead.',
            Rs256WebhookSigner::class,
            HmacSha256WebhookSigner::class
        ));

        $app = $this->getApplication(null, [
            'easy-webhook.signature.enabled' => true,
            'easy-webhook.signature.secret' => 'own-secret',
            'easy-webhook.signature.signer' => Rs256WebhookSigner::class,
        ]);

        self::assertInstanceOf(Rs256WebhookSigner::class, $app->make(WebhookSignerInterface::class));
    }

    public function testNullSignatureSecretIsAcceptedWhenSignatureIsEnabled(): void
    {
        $app = $this->getApplication(null, [
            'easy-webhook.signature.enabled' => true,
            'easy-webhook.signature.secret' => null,
        ]);

        self::assertNull(\config('easy-webhook.signature.secret'));
        self::assertInstanceOf(WebhookClientInterface::class, $app->make(WebhookClientInterface::class));
    }

    public function testOwnSignatureSecretIsAcceptedWhenSignatureIsEnabled(): void
    {
        $app = $this->getApplication(null, [
            'easy-webhook.signature.enabled' => true,
            'easy-webhook.signature.secret' => 'own-secret',
        ]);

        self::assertInstanceOf(WebhookClientInterface::class, $app->make(WebhookClientInterface::class));
    }

    public function testSanity(): void
    {
        $app = $this->getApplication();

        self::assertInstanceOf(WebhookClientInterface::class, $app->make(WebhookClientInterface::class));
    }

    /**
     * @param class-string<\Throwable>|'null' $expectedThrowable
     */
    #[DataProvider('provideSendWebhookMiddlewareData')]
    public function testSendWebhookMiddlewareFollowsSsrfProtectionConfig(
        ?array $config,
        string $expectedThrowable,
        int $expectedRequestsCount,
    ): void {
        $app = $this->getApplication(null, $config);
        $httpClient = new MockHttpClient();
        $app->instance(ConfigServiceId::HttpClient->value, $httpClient);
        $middleware = $app->make(SendWebhookMiddleware::class);
        $webhook = Webhook::fromArray([
            'url' => 'https://eonx.com',
        ])->httpClientOptions([
            'proxy' => 'http://proxy.eonx.com',
        ]);

        $result = $middleware->process($webhook, new Stack([$middleware]));

        self::assertSame($expectedThrowable, \get_debug_type($result->getThrowable()));
        self::assertSame($expectedRequestsCount, $httpClient->getRequestsCount());
    }

    public function testSsrfAllowedHostsAreWiredIntoHttpClient(): void
    {
        $app = $this->getApplication(null, [
            // Request limits are on by default in 7.x and would wrap the SSRF client, keep it outermost
            'easy-webhook.request_limits.enabled' => false,
            'easy-webhook.ssrf_protection.allowed_hosts' => [' Api.AHI.UAT.Example ', ''],
        ]);

        $httpClient = $app->make(ConfigServiceId::HttpClient->value);
        self::assertInstanceOf(AllowedHostsHttpClient::class, $httpClient);

        $response = $httpClient->request('GET', 'https://api.ahi.uat.example/webhooks', [
            'resolve' => ['api.ahi.uat.example' => '10.24.80.5'],
        ]);
        $response->cancel();
        self::assertInstanceOf(ResponseInterface::class, $response);

        $this->expectException(TransportExceptionInterface::class);

        $httpClient->request('GET', 'https://other.example/webhooks', [
            'resolve' => ['other.example' => '10.24.80.5'],
        ]);
    }
}
