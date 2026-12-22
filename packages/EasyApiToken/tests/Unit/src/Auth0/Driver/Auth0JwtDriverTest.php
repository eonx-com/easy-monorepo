<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Auth0\Driver;

use EonX\EasyApiToken\Auth0\Driver\Auth0JwtDriver;
use EonX\EasyApiToken\Common\Exception\InvalidConfigurationException;
use EonX\EasyApiToken\Common\Exception\InvalidEasyApiTokenFromRequestException;
use EonX\EasyApiToken\Common\Generator\TokenGenerator;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;
use Firebase\JWT\JWT;
use OpenSSLCertificate;
use OpenSSLCertificateSigningRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class Auth0JwtDriverTest extends AbstractUnitTestCase
{
    private const string AUDIENCE = 'my-identifier';

    private const string DOMAIN = 'example.com';

    private const string ISSUER = 'https://auth.example.com/';

    private const string KEY = '1234567890123456789012345678901234567890123456789012345678901234';

    private const string TENANT_ISSUER = 'https://example.com/';

    /**
     * @see testDecodeSucceedsWithAuthorizedIssuer
     */
    public static function provideAuthorizedIssuers(): iterable
    {
        yield 'the first authorized issuer' => [
            'authorizedIss' => [self::ISSUER, 'https://second.example.com/'],
            'issuer' => self::ISSUER,
        ];

        yield 'the second authorized issuer' => [
            'authorizedIss' => [self::ISSUER, 'https://second.example.com/'],
            'issuer' => 'https://second.example.com/',
        ];

        yield 'the tenant domain issuer when it is authorized' => [
            'authorizedIss' => [self::ISSUER, self::TENANT_ISSUER],
            'issuer' => self::TENANT_ISSUER,
        ];
    }

    /**
     * @see testDecodeThrowsWithInvalidToken
     */
    public static function provideInvalidTokens(): iterable
    {
        $validClaims = [
            'aud' => self::AUDIENCE,
            'exp' => \time() + 60,
            'iss' => self::ISSUER,
        ];

        yield 'expired token' => [
            'token' => JWT::encode(['exp' => \time() - 120] + $validClaims, self::KEY, 'HS256'),
            'expectedMessage' => 'Expiration Time (exp) claim error in the token',
        ];

        yield 'token of another audience' => [
            'token' => JWT::encode(['aud' => 'another-audience'] + $validClaims, self::KEY, 'HS256'),
            'expectedMessage' => 'Audience (aud) claim mismatch in the token; '
                . 'expected "my-identifier", found "another-audience"',
        ];

        yield 'token signed with another key' => [
            'token' => JWT::encode($validClaims, \strrev(self::KEY), 'HS256'),
            'expectedMessage' => 'Cannot verify signature',
        ];

        yield 'token signed with algorithm that is not allowed' => [
            'token' => JWT::encode($validClaims, self::KEY, 'HS512'),
            'expectedMessage' => 'Expected token signed with "HS256" algorithm, but token uses "HS512"',
        ];
    }

    /**
     * @see testDecodeThrowsWithUnauthorizedIssuer
     */
    public static function provideUnauthorizedIssuers(): iterable
    {
        yield 'the tenant domain issuer when it is not authorized' => [
            'issuer' => self::TENANT_ISSUER,
        ];

        yield 'an unknown issuer' => [
            'issuer' => 'https://unknown.example.com/',
        ];
    }

    public function testConstructorThrowsWithoutAuthorizedIssuers(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Auth0 requires at least one authorized issuer');

        $this->createDriver([]);
    }

    #[DataProvider('provideAuthorizedIssuers')]
    public function testDecodeSucceedsWithAuthorizedIssuer(array $authorizedIss, string $issuer): void
    {
        $sut = $this->createDriver($authorizedIss);

        $result = $sut->decode($this->createToken($issuer));

        self::assertSame($issuer, $result['iss']);
    }

    public function testDecodeSucceedsWithCachedPublicKey(): void
    {
        $privateKey = (string) \file_get_contents(__DIR__ . '/../../../../Fixture/keys/jwt_private.pem');
        $cache = new ArrayAdapter();
        $cacheItem = $cache->getItem(\hash('sha256', 'https://example.com/.well-known/jwks.json'));
        $cache->save($cacheItem->set([
            'key-id' => [
                'x5c' => [$this->createCertificate($privateKey)],
            ],
        ]));
        $claims = [
            'aud' => self::AUDIENCE,
            'exp' => \time() + 60,
            'iss' => self::ISSUER,
        ];
        $sut = new Auth0JwtDriver([self::AUDIENCE], [self::ISSUER], self::DOMAIN, cache: $cache);

        $result = $sut->decode(JWT::encode($claims, $privateKey, 'RS256', 'key-id'));

        self::assertSame($claims, $result);
    }

    #[DataProvider('provideInvalidTokens')]
    public function testDecodeThrowsWithInvalidToken(string $token, string $expectedMessage): void
    {
        $sut = $this->createDriver([self::ISSUER]);

        $this->expectException(InvalidEasyApiTokenFromRequestException::class);
        $this->expectExceptionMessage($expectedMessage);

        $sut->decode($token);
    }

    #[DataProvider('provideUnauthorizedIssuers')]
    public function testDecodeThrowsWithUnauthorizedIssuer(string $issuer): void
    {
        $sut = $this->createDriver([self::ISSUER]);

        $this->expectException(InvalidEasyApiTokenFromRequestException::class);
        $this->expectExceptionMessage(\sprintf('Issuer "%s" is not authorized', $issuer));

        $sut->decode($this->createToken($issuer));
    }

    public function testDecodeThrowsWithoutDomain(): void
    {
        $sut = new Auth0JwtDriver([self::AUDIENCE], [self::ISSUER], '', self::KEY);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Auth0 requires domain to fetch JWKs');

        $sut->decode($this->createToken(self::ISSUER));
    }

    public function testEncodeAcceptsObject(): void
    {
        $sut = new Auth0JwtDriver([self::AUDIENCE], [self::ISSUER], self::DOMAIN, self::KEY);

        $token = $sut->encode((object) [
            'lifetime' => 60,
            'roles' => ['https://example.com/roles' => ['admin']],
            'scopes' => ['read'],
            'sub' => 'some-user-id',
        ]);

        $result = $sut->decode($token);
        self::assertSame(self::AUDIENCE, $result['aud']);
        self::assertSame(self::ISSUER, $result['iss']);
        self::assertSame(['admin'], $result['https://example.com/roles']);
        self::assertSame(['read'], $result['scopes']);
        self::assertSame('some-user-id', $result['sub']);
        self::assertSame(60, $result['exp'] - $result['iat']);
    }

    private function createCertificate(string $privateKey): string
    {
        $request = \openssl_csr_new(['commonName' => self::DOMAIN], $privateKey);
        self::assertInstanceOf(OpenSSLCertificateSigningRequest::class, $request);
        $certificate = \openssl_csr_sign($request, null, $privateKey, 1);
        self::assertInstanceOf(OpenSSLCertificate::class, $certificate);
        \openssl_x509_export($certificate, $output);

        return \str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----', "\n"], '', $output);
    }

    /**
     * @param string[] $authorizedIss
     */
    private function createDriver(array $authorizedIss): Auth0JwtDriver
    {
        return new Auth0JwtDriver([self::AUDIENCE], $authorizedIss, self::DOMAIN, self::KEY, null, ['HS256']);
    }

    private function createToken(string $issuer): string
    {
        return new TokenGenerator(self::AUDIENCE, self::KEY, $issuer)
            ->generate([], null, null, null, false);
    }
}
