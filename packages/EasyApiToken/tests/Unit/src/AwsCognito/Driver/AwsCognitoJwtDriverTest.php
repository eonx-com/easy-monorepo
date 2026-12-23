<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\AwsCognito\Driver;

use EonX\EasyApiToken\AwsCognito\Driver\AwsCognitoJwtDriver;
use EonX\EasyApiToken\AwsCognito\ValueObject\UserPoolConfig;
use EonX\EasyApiToken\Common\Exception\InvalidJwtException;
use EonX\EasyApiToken\Common\Exception\MethodNotSupportedException;
use EonX\EasyApiToken\Tests\Stub\Provider\AwsCognitoJwkProviderStub;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\SignatureInvalidException;
use OpenSSLAsymmetricKey;
use PHPUnit\Framework\Attributes\DataProvider;
use UnexpectedValueException;

final class AwsCognitoJwtDriverTest extends AbstractUnitTestCase
{
    private const string ISSUER = 'https://cognito-idp.region.amazonaws.com/user-pool-id';

    private const string KEY_ID = 'key-id';

    protected function tearDown(): void
    {
        JWT::$leeway = 0;

        parent::tearDown();
    }

    /**
     * @see testDecodeThrowsWithInvalidClaims
     */
    public static function provideInvalidClaims(): iterable
    {
        yield 'access token of another app client' => [
            'claims' => [
                'client_id' => 'another-app',
                'iss' => self::ISSUER,
                'token_use' => 'access',
            ],
            'expectedMessage' => 'Invalid audience "another-app", expected "app"',
        ];

        yield 'ID token of another app client' => [
            'claims' => [
                'aud' => 'another-app',
                'iss' => self::ISSUER,
                'token_use' => 'id',
            ],
            'expectedMessage' => 'Invalid audience "another-app", expected "app"',
        ];

        yield 'access token without client ID' => [
            'claims' => [
                'aud' => 'app',
                'iss' => self::ISSUER,
                'token_use' => 'access',
            ],
            'expectedMessage' => 'Invalid audience "", expected "app"',
        ];

        yield 'token without type' => [
            'claims' => [
                'aud' => 'app',
                'client_id' => 'app',
                'iss' => self::ISSUER,
            ],
            'expectedMessage' => 'Invalid audience "", expected "app"',
        ];

        yield 'token of another user pool' => [
            'claims' => [
                'aud' => 'app',
                'iss' => 'https://cognito-idp.region.amazonaws.com/another-user-pool-id',
                'token_use' => 'id',
            ],
            'expectedMessage' => 'Invalid issuer "https://cognito-idp.region.amazonaws.com/another-user-pool-id", '
                . 'expected "https://cognito-idp.region.amazonaws.com/user-pool-id"',
        ];

        yield 'token without issuer' => [
            'claims' => [
                'aud' => 'app',
                'token_use' => 'id',
            ],
            'expectedMessage' => 'Invalid issuer "", '
                . 'expected "https://cognito-idp.region.amazonaws.com/user-pool-id"',
        ];
    }

    /**
     * @see testDecodeSucceeds
     */
    public static function provideValidClaims(): iterable
    {
        yield 'access token' => [
            'claims' => [
                'client_id' => 'app',
                'iss' => self::ISSUER,
                'token_use' => 'access',
            ],
        ];

        yield 'ID token' => [
            'claims' => [
                'aud' => 'app',
                'iss' => self::ISSUER,
                'token_use' => 'id',
            ],
        ];
    }

    public function testDecodeRestoresGlobalLeewayAfterFailure(): void
    {
        $userPoolConfig = new UserPoolConfig('app', 'region', 'user-pool-id');
        $jwkProvider = new AwsCognitoJwkProviderStub([self::KEY_ID => $this->getPublicKey()]);
        $sut = new AwsCognitoJwtDriver($userPoolConfig, $jwkProvider, 60);

        try {
            $sut->decode($this->createExpiredToken($userPoolConfig));
            self::fail('The token expired 120 seconds ago is decoded with a leeway of 60 seconds');
        } catch (ExpiredException) {
            self::assertSame(0, JWT::$leeway);
        }
    }

    #[DataProvider('provideValidClaims')]
    public function testDecodeSucceeds(array $claims): void
    {
        $token = JWT::encode($claims, $this->getPrivateKey(), 'RS256', self::KEY_ID);

        $result = $this->createDriver()
            ->decode($token);

        self::assertSame($claims, (array) $result);
    }

    public function testDecodeSucceedsWithEachKeyOfUserPool(): void
    {
        $claims = [
            'client_id' => 'app',
            'iss' => self::ISSUER,
            'token_use' => 'access',
        ];
        $secondKey = \openssl_pkey_new();
        self::assertInstanceOf(OpenSSLAsymmetricKey::class, $secondKey);
        $secondKeyDetails = \openssl_pkey_get_details($secondKey);
        self::assertIsArray($secondKeyDetails);
        $jwkProvider = new AwsCognitoJwkProviderStub([
            'key-1' => $this->getPublicKey(),
            'key-2' => $secondKeyDetails['key'],
        ]);
        $sut = new AwsCognitoJwtDriver(new UserPoolConfig('app', 'region', 'user-pool-id'), $jwkProvider);

        $firstResult = $sut->decode(JWT::encode($claims, $this->getPrivateKey(), 'RS256', 'key-1'));
        $secondResult = $sut->decode(JWT::encode($claims, $secondKey, 'RS256', 'key-2'));

        self::assertSame($claims, (array) $firstResult);
        self::assertSame($claims, (array) $secondResult);
    }

    public function testDecodeSucceedsWithGivenAlgorithm(): void
    {
        $claims = [
            'client_id' => 'app',
            'iss' => self::ISSUER,
            'token_use' => 'access',
        ];
        $sut = new AwsCognitoJwtDriver(
            new UserPoolConfig('app', 'region', 'user-pool-id'),
            new AwsCognitoJwkProviderStub([self::KEY_ID => $this->getPublicKey()]),
            defaultJwtAlgorithm: 'RS512'
        );

        $result = $sut->decode(JWT::encode($claims, $this->getPrivateKey(), 'RS512', self::KEY_ID));

        self::assertSame($claims, (array) $result);
    }

    public function testDecodeSucceedsWithLeewayWithoutChangingOtherDrivers(): void
    {
        $userPoolConfig = new UserPoolConfig('app', 'region', 'user-pool-id');
        $jwkProvider = new AwsCognitoJwkProviderStub([self::KEY_ID => $this->getPublicKey()]);
        $token = $this->createExpiredToken($userPoolConfig);

        $sut = new AwsCognitoJwtDriver($userPoolConfig, $jwkProvider, 300);

        $result = $sut->decode($token);

        self::assertSame('subject', $result->sub ?? null);
        self::assertSame(0, JWT::$leeway);
        $this->expectException(ExpiredException::class);
        $driverWithoutLeeway = new AwsCognitoJwtDriver($userPoolConfig, $jwkProvider);
        $driverWithoutLeeway->decode($token);
    }

    public function testDecodeSucceedsWithoutLeewayUsingGlobalLeeway(): void
    {
        JWT::$leeway = 300;
        $userPoolConfig = new UserPoolConfig('app', 'region', 'user-pool-id');
        $jwkProvider = new AwsCognitoJwkProviderStub([self::KEY_ID => $this->getPublicKey()]);
        $sut = new AwsCognitoJwtDriver($userPoolConfig, $jwkProvider);

        $result = $sut->decode($this->createExpiredToken($userPoolConfig));

        self::assertSame('subject', $result->sub ?? null);
        self::assertSame(300, JWT::$leeway);
    }

    #[DataProvider('provideInvalidClaims')]
    public function testDecodeThrowsWithInvalidClaims(array $claims, string $expectedMessage): void
    {
        $token = JWT::encode($claims, $this->getPrivateKey(), 'RS256', self::KEY_ID);

        $this->expectException(InvalidJwtException::class);
        $this->expectExceptionMessage($expectedMessage);

        $this->createDriver()
            ->decode($token);
    }

    public function testDecodeThrowsWithInvalidSignature(): void
    {
        [$header, , $signature] = \explode('.', $this->createValidToken());
        $payload = JWT::urlsafeB64Encode('{"client_id":"app","token_use":"access","sub":"another-user"}');

        $this->expectException(SignatureInvalidException::class);
        $this->expectExceptionMessage('Signature verification failed');

        $this->createDriver()
            ->decode($header . '.' . $payload . '.' . $signature);
    }

    public function testDecodeThrowsWithPublicKeyUsedAsHmacSecret(): void
    {
        $token = JWT::encode(['client_id' => 'app'], $this->getPublicKey(), 'HS256', self::KEY_ID);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Incorrect key for this algorithm');

        $this->createDriver()
            ->decode($token);
    }

    public function testDecodeThrowsWithUnknownKeyId(): void
    {
        $token = JWT::encode(['client_id' => 'app'], $this->getPrivateKey(), 'RS256', 'another-key-id');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('"kid" invalid, unable to lookup correct key');

        $this->createDriver()
            ->decode($token);
    }

    public function testEncodeNotSupported(): void
    {
        $this->expectException(MethodNotSupportedException::class);

        new AwsCognitoJwtDriver(new UserPoolConfig('app', 'region', 'user-pool-id'))
            ->encode([]);
    }

    private function createDriver(): AwsCognitoJwtDriver
    {
        return new AwsCognitoJwtDriver(
            new UserPoolConfig('app', 'region', 'user-pool-id'),
            new AwsCognitoJwkProviderStub([self::KEY_ID => $this->getPublicKey()])
        );
    }

    private function createExpiredToken(UserPoolConfig $userPoolConfig): string
    {
        $payload = [
            'client_id' => $userPoolConfig->getAppClientId(),
            'exp' => \time() - 120,
            'iss' => $userPoolConfig->getIssuingUrl(),
            'sub' => 'subject',
            'token_use' => 'access',
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256', self::KEY_ID);
    }

    private function createValidToken(): string
    {
        $claims = [
            'client_id' => 'app',
            'iss' => self::ISSUER,
            'token_use' => 'access',
        ];

        return JWT::encode($claims, $this->getPrivateKey(), 'RS256', self::KEY_ID);
    }

    private function getPrivateKey(): string
    {
        return (string) \file_get_contents(__DIR__ . '/../../../../Fixture/keys/jwt_private.pem');
    }

    private function getPublicKey(): string
    {
        return (string) \file_get_contents(__DIR__ . '/../../../../Fixture/keys/jwt_public.pem');
    }
}
