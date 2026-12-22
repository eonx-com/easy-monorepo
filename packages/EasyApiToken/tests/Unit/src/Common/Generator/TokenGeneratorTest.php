<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Common\Generator;

use EonX\EasyApiToken\Common\Generator\TokenGenerator;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class TokenGeneratorTest extends AbstractUnitTestCase
{
    private const string SECRET = "\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff"
        . "\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff\xfb\xef\xff";

    private const string URL_SAFE_BASE64_SECRET = '--__--__--__--__--__--__--__--__--__--__--__';

    public function testGenerateAddsOptionalClaims(): void
    {
        $token = new TokenGenerator('some-audience', self::SECRET, 'https://issuer.example.com/')
            ->generate(['read'], ['https://example.com/roles' => ['admin']], 'some-user-id', 60, false);

        $payload = $this->decode($token);
        self::assertSame('https://issuer.example.com/', $payload['iss']);
        self::assertSame(['admin'], $payload['https://example.com/roles']);
        self::assertSame('some-user-id', $payload['sub']);
        self::assertSame(60, $payload['exp'] - $payload['iat']);
    }

    public function testGenerateUsesDefaults(): void
    {
        $token = new TokenGenerator('some-audience', self::URL_SAFE_BASE64_SECRET)
            ->generate(['read', 'write']);

        $payload = $this->decode($token);
        self::assertSame(['aud', 'exp', 'iat', 'scopes', 'jti'], \array_keys($payload));
        self::assertSame('some-audience', $payload['aud']);
        self::assertSame(['read', 'write'], $payload['scopes']);
        self::assertSame(3600, $payload['exp'] - $payload['iat']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $payload['jti']);
    }

    private function decode(string $token): array
    {
        return (array) JWT::decode($token, new Key(self::SECRET, 'HS256'));
    }
}
