<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Application\Common\Provider;

use EonX\EasyApiToken\Tests\Application\AbstractApplicationTestCase;
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\DataProvider;

final class AbstractFirewallAwareDecoderProviderTest extends AbstractApplicationTestCase
{
    /**
     * @see testDecodeUsesDefaultDecoderOfRequestFirewall
     */
    public static function provideFirewallData(): iterable
    {
        yield 'admin firewall' => [
            'uri' => '/admin/token',
            'authorization' => 'Bearer ' . self::createJwt(),
            'expectedToken' => '{"sub":"some-user-id"}',
        ];

        yield 'api firewall' => [
            'uri' => '/api/token',
            'authorization' => 'Basic ' . \base64_encode('some-key:'),
            'expectedToken' => '{"api_key":"some-key"}',
        ];

        yield 'no firewall' => [
            'uri' => '/public/token',
            'authorization' => 'Basic ' . \base64_encode('user:password'),
            'expectedToken' => '{"password":"password","username":"user"}',
        ];
    }

    public function testDecodeReturnsNullWithTokenOfAnotherFirewall(): void
    {
        $result = self::requestToken('/api/token', 'Bearer ' . self::createJwt());

        self::assertSame('null', $result);
    }

    #[DataProvider('provideFirewallData')]
    public function testDecodeUsesDefaultDecoderOfRequestFirewall(
        string $uri,
        string $authorization,
        string $expectedToken,
    ): void {
        $result = self::requestToken($uri, $authorization);

        self::assertSame($expectedToken, $result);
    }

    public function testDecodeUsesFirewallOfEachRequestInSameProcess(): void
    {
        $adminResult = self::requestToken('/admin/token', 'Bearer ' . self::createJwt());
        $apiResult = self::requestToken('/api/token', 'Basic ' . \base64_encode('some-key:'));

        self::assertSame('{"sub":"some-user-id"}', $adminResult);
        self::assertSame('{"api_key":"some-key"}', $apiResult);
    }

    private static function createJwt(): string
    {
        $privateKey = (string) \file_get_contents(__DIR__ . '/../../../../Fixture/keys/jwt_private.pem');

        return JWT::encode(['sub' => 'some-user-id'], $privateKey, 'RS256');
    }
}
