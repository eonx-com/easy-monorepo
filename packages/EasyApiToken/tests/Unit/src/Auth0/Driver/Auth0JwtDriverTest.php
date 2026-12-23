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
use PsrDiscovery\Implementations\Psr18\Clients;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class Auth0JwtDriverTest extends AbstractUnitTestCase
{
    private const string AUDIENCE = 'my-identifier';

    private const string DOMAIN = 'example.com';

    private const string ISSUER = 'https://auth.example.com/';

    private const string KEY = '1234567890123456789012345678901234567890123456789012345678901234';

    private const string TENANT_ISSUER = 'https://example.com/';

    protected function tearDown(): void
    {
        Clients::use(null);

        parent::tearDown();
    }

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

    public function testDecodeFetchesPublicKeyAgainWhenItsCacheIsExpired(): void
    {
        $privateKey = (string) \file_get_contents(__DIR__ . '/../../../../Fixture/keys/jwt_private.pem');
        $jwks = [
            'keys' => [
                [
                    'kid' => 'key-id',
                    'x5c' => [$this->createCertificate($privateKey)],
                ],
            ],
        ];
        $httpClient = new MockHttpClient(static fn(): JsonMockResponse => new JsonMockResponse($jwks));
        Clients::use(new Psr18Client($httpClient));
        $claims = [
            'aud' => self::AUDIENCE,
            'exp' => \time() + 60,
            'iss' => self::ISSUER,
        ];
        $token = JWT::encode($claims, $privateKey, 'RS256', 'key-id');
        $sut = new Auth0JwtDriver(
            [self::AUDIENCE],
            [self::ISSUER],
            self::DOMAIN,
            cache: new ArrayAdapter(),
            cacheTtl: 0
        );

        $firstResult = $sut->decode($token);
        $secondResult = $sut->decode($token);

        self::assertSame($claims, $firstResult);
        self::assertSame($claims, $secondResult);
        self::assertSame(2, $httpClient->getRequestsCount());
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

    public function testDecodeThrowsWithAlgorithmOutsideAllowedList(): void
    {
        $sut = new Auth0JwtDriver(
            [self::AUDIENCE],
            [self::ISSUER],
            self::DOMAIN,
            self::KEY,
            allowedAlgorithms: ['RS256']
        );

        $this->expectException(InvalidEasyApiTokenFromRequestException::class);
        $this->expectExceptionMessage('Expected token signed with "RS256" algorithm, but token uses "HS256"');

        $sut->decode($this->createToken(self::ISSUER));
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

    public function testEncodeUsesGivenAudience(): void
    {
        $sut = new Auth0JwtDriver(
            ['some-audience', 'another-audience'],
            [self::ISSUER],
            self::DOMAIN,
            self::KEY,
            'another-audience'
        );

        $token = $sut->encode([]);

        self::assertSame('another-audience', $sut->decode($token)['aud']);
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
