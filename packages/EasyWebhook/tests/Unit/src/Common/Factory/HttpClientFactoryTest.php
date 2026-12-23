<?php
declare(strict_types=1);

namespace EonX\EasyWebhook\Tests\Unit\Common\Factory;

use EonX\EasyWebhook\Common\Exception\InvalidSsrfProtectionConfigException;
use EonX\EasyWebhook\Common\Factory\HttpClientFactory;
use EonX\EasyWebhook\Common\HttpClient\AllowedHostsHttpClient;
use EonX\EasyWebhook\Common\HttpClient\RequestLimitsHttpClient;
use EonX\EasyWebhook\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class HttpClientFactoryTest extends AbstractUnitTestCase
{
    /**
     * @see testRejectsAllowedHostThatIsNotABareHostname
     */
    public static function provideInvalidAllowedHosts(): iterable
    {
        yield 'Scheme' => ['https://api.example.com'];

        yield 'Path' => ['api.example.com/webhooks'];

        yield 'Port zero' => ['api.example.com:0'];

        yield 'Port out of range' => ['api.example.com:65536'];

        yield 'Port not numeric' => ['api.example.com:https'];

        yield 'Scheme and port' => ['https://api.example.com:443'];

        yield 'Inner whitespace' => ['api. example.com'];

        yield 'IPv4 literal' => ['10.24.80.5'];

        yield 'IPv6 literal' => ['::1'];

        yield 'Short IPv4' => ['127.1'];

        yield 'Decimal IPv4' => ['2130706433'];

        yield 'Octal IPv4' => ['017700000001'];

        yield 'Hex IPv4' => ['0x7f000001'];

        yield 'Mixed hex IPv4' => ['0x7f.1'];
    }

    /**
     * @see testRejectsIpLiteralAllowedHostAsIpAddress
     */
    public static function provideIpLiteralAllowedHosts(): iterable
    {
        yield 'IPv6 loopback' => ['::1'];

        yield 'Bracketed IPv6' => ['[::1]'];

        yield 'IPv6 ULA' => ['fd00::1'];

        yield 'Short IPv4 with port' => ['127.1:443'];

        yield 'IPv4 with trailing dot' => ['127.0.0.1.'];

        yield 'Short IPv4 with trailing dot' => ['127.1.'];

        yield 'Decimal IPv4 with trailing dot' => ['2130706433.'];

        yield 'Hex IPv4 with trailing dot' => ['0x7f000001.'];
    }

    public function testAcceptsAllowedHostWithPort(): void
    {
        $httpClient = new HttpClientFactory(allowedHosts: ['internal.example.com:8443'])->create();

        $response = $httpClient->request('GET', 'https://internal.example.com:8443/', [
            'resolve' => ['internal.example.com' => '10.24.80.5'],
        ]);
        $response->cancel();

        self::assertInstanceOf(ResponseInterface::class, $response);
        $this->assertRequestBlocked($httpClient, 'https://internal.example.com/', [
            'resolve' => ['internal.example.com' => '10.24.80.5'],
        ]);
    }

    public function testAllowedHostBypassesGuardButOtherHostsStayBlocked(): void
    {
        $httpClient = new HttpClientFactory(allowedHosts: ['internal.example.com'])->create();

        $response = $httpClient->request('GET', 'http://internal.example.com/', [
            'resolve' => ['internal.example.com' => '10.24.80.5'],
        ]);
        $response->cancel();

        self::assertInstanceOf(ResponseInterface::class, $response);
        $this->assertRequestBlocked($httpClient, 'http://other.example.com/', [
            'resolve' => ['other.example.com' => '10.24.80.5'],
        ]);
    }

    /**
     * allowed_ranges must carve out only the range it removes: after allowing IPv4 localhost, a
     * loopback request passes the SSRF gate while the cloud metadata endpoint stays blocked. The
     * gate runs synchronously in request(), which is otherwise lazy, so no network call is made
     */
    public function testAllowedRangesCarveOutMatchingDefaultButKeepOthersBlocked(): void
    {
        $httpClient = new HttpClientFactory(allowedRanges: ['127.0.0.0/8'])->create();

        $response = $httpClient->request('GET', 'http://127.0.0.1/');
        $response->cancel();

        self::assertInstanceOf(ResponseInterface::class, $response);
        $this->assertRequestBlocked($httpClient, 'http://169.254.169.254/latest/meta-data/');
    }

    public function testCreate(): void
    {
        self::assertInstanceOf(HttpClientInterface::class, new HttpClientFactory()->create());
    }

    public function testCreateAppliesNoRequestLimitsWhenDisabled(): void
    {
        $httpClientFactory = new HttpClientFactory(requestLimitsEnabled: false);

        self::assertNotInstanceOf(RequestLimitsHttpClient::class, $httpClientFactory->create());
    }

    public function testCreateBlocksExtraRanges(): void
    {
        $httpClientFactory = new HttpClientFactory(
            extraBlockedRanges: ['8.8.8.8/32'],
            requestLimitsEnabled: false
        );

        self::assertInstanceOf(AllowedHostsHttpClient::class, $httpClientFactory->create());
    }

    public function testCreateBlocksPrivateNetworksByDefault(): void
    {
        $httpClientFactory = new HttpClientFactory(requestLimitsEnabled: false);

        self::assertInstanceOf(AllowedHostsHttpClient::class, $httpClientFactory->create());
    }

    public function testCreateReturnsPlainClientWhenProtectionDisabled(): void
    {
        $httpClientFactory = new HttpClientFactory(
            blockPrivateNetworks: false,
            requestLimitsEnabled: false
        );
        $httpClient = $httpClientFactory->create();

        self::assertInstanceOf(HttpClientInterface::class, $httpClient);
        self::assertNotInstanceOf(AllowedHostsHttpClient::class, $httpClient);
    }

    public function testCreateWithAllowedRanges(): void
    {
        $httpClientFactory = new HttpClientFactory(
            allowedRanges: ['127.0.0.0/8'],
            requestLimitsEnabled: false
        );

        self::assertInstanceOf(AllowedHostsHttpClient::class, $httpClientFactory->create());
    }

    public function testDoesNotValidateAllowedHostsWhenProtectionDisabled(): void
    {
        $httpClient = new HttpClientFactory(blockPrivateNetworks: false, allowedHosts: ['https://api.example.com'])
            ->create();

        self::assertNotInstanceOf(AllowedHostsHttpClient::class, $httpClient);
    }

    public function testDoesNotValidateAllowedRangesWhenProtectionDisabled(): void
    {
        // Protection off -> allowed_ranges is inert, so an otherwise-invalid entry must not throw
        $httpClientFactory = new HttpClientFactory(
            blockPrivateNetworks: false,
            allowedRanges: ['8.8.8.8/32'],
            requestLimitsEnabled: false
        );

        self::assertNotInstanceOf(AllowedHostsHttpClient::class, $httpClientFactory->create());
    }

    public function testEmptyAllowedHostEntriesMeanEmptyAllowlist(): void
    {
        self::assertSame([], HttpClientFactory::normalizeAllowedHosts(['']));
        self::assertSame([], HttpClientFactory::normalizeAllowedHosts([null]));

        $httpClientFactory = new HttpClientFactory(allowedHosts: ['']);
        $httpClient = $httpClientFactory->create();

        $this->assertRequestBlocked($httpClient, 'http://169.254.169.254/latest/meta-data/');
    }

    /**
     * extra_blocked_ranges must be added to the defaults, not replace them: the extra range and
     * the standard private/reserved ranges are both blocked
     */
    public function testExtraBlockedRangesAddToDefaultsWithoutReplacing(): void
    {
        $httpClient = new HttpClientFactory(extraBlockedRanges: ['8.8.8.8/32'])->create();

        $this->assertRequestBlocked($httpClient, 'http://8.8.8.8/');
        $this->assertRequestBlocked($httpClient, 'http://169.254.169.254/latest/meta-data/');
    }

    public function testNormalizesAllowedHosts(): void
    {
        self::assertSame(
            ['api.ahi.example', 'other.example', 'padded.example:80'],
            HttpClientFactory::normalizeAllowedHosts([
                ' Api.AHI.Example ',
                '',
                'other.example',
                'API.ahi.example',
                'padded.example:00080',
            ])
        );

        $httpClient = new HttpClientFactory(allowedHosts: [' Api.AHI.Example '])->create();

        $response = $httpClient->request('GET', 'http://api.ahi.example/', [
            'resolve' => ['api.ahi.example' => '10.24.80.5'],
        ]);
        $response->cancel();

        self::assertInstanceOf(ResponseInterface::class, $response);
    }

    #[DataProvider('provideInvalidAllowedHosts')]
    public function testRejectsAllowedHostThatIsNotABareHostname(string $allowedHost): void
    {
        $this->expectException(InvalidSsrfProtectionConfigException::class);

        new HttpClientFactory(allowedHosts: [$allowedHost]);
    }

    public function testRejectsAllowedRangeCoveredByBroaderRange(): void
    {
        // Build the overlap from our own ranges so it does not depend on Symfony's version-specific
        // defaults (e.g. ::/96 only exists from http-foundation 7.4.13). Removing 203.0.113.5/32
        // leaves it covered by the broader 203.0.113.0/24, so the address stays blocked; this must
        // fail loudly, not silently do nothing
        $this->expectException(InvalidSsrfProtectionConfigException::class);

        new HttpClientFactory(
            extraBlockedRanges: ['203.0.113.0/24', '203.0.113.5/32'],
            allowedRanges: ['203.0.113.5/32']
        );
    }

    public function testRejectsAllowedRangeThatIsNotADefault(): void
    {
        // A non-default range (typo, non-canonical CIDR, or public IP) would carve out nothing
        $this->expectException(InvalidSsrfProtectionConfigException::class);

        new HttpClientFactory(allowedRanges: ['8.8.8.8/32']);
    }

    #[DataProvider('provideIpLiteralAllowedHosts')]
    public function testRejectsIpLiteralAllowedHostAsIpAddress(string $allowedHost): void
    {
        $this->expectException(InvalidSsrfProtectionConfigException::class);
        $this->expectExceptionMessage('is an IP address');

        new HttpClientFactory(allowedHosts: [$allowedHost]);
    }

    public function testRejectsSecondInvalidAllowedHost(): void
    {
        $this->expectException(InvalidSsrfProtectionConfigException::class);
        $this->expectExceptionMessage('"some-host.example:0" has an invalid port');

        new HttpClientFactory(allowedHosts: ['other-host.example', 'some-host.example:0']);
    }

    public function testRejectsSecondInvalidAllowedRange(): void
    {
        $this->expectException(InvalidSsrfProtectionConfigException::class);
        $this->expectExceptionMessage('"8.8.8.8/32" does not match any blocked range');

        new HttpClientFactory(allowedRanges: ['10.0.0.0/8', '8.8.8.8/32']);
    }

    /**
     * A request whose resolved IP falls in a blocked range is rejected up-front, before any
     * connection is attempted, so this is deterministic and needs no network. The link-local
     * 169.254.0.0/16 range covers the cloud metadata endpoint that SSRF payloads target
     */
    public function testRequestToCloudMetadataEndpointIsBlocked(): void
    {
        $httpClientFactory = new HttpClientFactory();
        $httpClient = $httpClientFactory->create();

        $this->expectException(TransportExceptionInterface::class);

        $httpClient->request('GET', 'http://169.254.169.254/latest/meta-data/');
    }

    /**
     * DNS-rebinding: a public hostname pinned (via the resolve option, so no real lookup) to the
     * cloud metadata IP. This is the case a URL-string check cannot catch and is what this guard
     * really buys — the block is enforced on the RESOLVED IP, which NoPrivateNetworkHttpClient
     * inspects before any connection
     */
    public function testRequestToPublicHostResolvingToPrivateIpIsBlocked(): void
    {
        $httpClientFactory = new HttpClientFactory();
        $httpClient = $httpClientFactory->create();

        $this->expectException(TransportExceptionInterface::class);

        $httpClient->request('GET', 'http://evil.example.com/', [
            'resolve' => ['evil.example.com' => '169.254.169.254'],
        ]);
    }

    private function assertRequestBlocked(HttpClientInterface $httpClient, string $url, array $options = []): void
    {
        $blocked = false;

        try {
            $httpClient->request('GET', $url, $options)
                ->cancel();
        } catch (TransportExceptionInterface) {
            $blocked = true;
        }

        self::assertTrue($blocked, "Expected request to {$url} to be blocked");
    }
}
