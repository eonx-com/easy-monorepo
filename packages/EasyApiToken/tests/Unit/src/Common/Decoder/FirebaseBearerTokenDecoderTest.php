<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Common\Decoder;

use EonX\EasyApiToken\Common\Decoder\BearerTokenDecoder;
use EonX\EasyApiToken\Common\ValueObject\Jwt;
use Psr\Log\LogLevel;
use Symfony\Component\HttpKernel\Log\Logger;

final class FirebaseBearerTokenDecoderTest extends AbstractFirebaseJwtTokenTestCase
{
    public function testJwtTokenDecodeSuccessfully(): void
    {
        foreach (self::$algos as $algo) {
            $key = self::$key;

            if ($this->isAlgoRs($algo)) {
                $key = $this->getOpenSslPublicKey();
                $key = $key === false ? null : $key;
            }

            $jwtDriver = $this->createFirebaseJwtDriver($algo, $key);

            /** @var \EonX\EasyApiToken\Common\ValueObject\Jwt $token */
            $token = new BearerTokenDecoder($jwtDriver)
                ->decode($this->createRequest([
                    'HTTP_AUTHORIZATION' => 'Bearer ' . $this->createToken($algo),
                ]));

            $payload = $token->getPayload();

            self::assertInstanceOf(Jwt::class, $token);

            foreach (self::$tokenPayload as $key => $value) {
                self::assertArrayHasKey($key, $payload);
                self::assertEquals($value, $payload[$key]);
            }
        }
    }

    public function testJwtTokenKeepsOriginalToken(): void
    {
        $jwt = $this->createToken();

        $token = new BearerTokenDecoder($this->createFirebaseJwtDriver())
            ->decode($this->createRequest([
                'HTTP_AUTHORIZATION' => 'Bearer ' . $jwt,
            ]));

        self::assertSame($jwt, \trim((string) $token?->getOriginalToken()));
    }

    public function testJwtTokenLogsReasonIfUnableToDecodeToken(): void
    {
        /** @var resource $output */
        $output = \fopen('php://memory', 'r+');
        $decoder = new BearerTokenDecoder(
            $this->createFirebaseJwtDriver(),
            null,
            new Logger(LogLevel::INFO, $output)
        );

        $token = $decoder->decode($this->createRequest([
            'HTTP_AUTHORIZATION' => 'Bearer WeirdTokenHere',
        ]));

        self::assertNull($token);
        self::assertStringContainsString(
            '[info] Invalid JWT token from request: "Wrong number of segments"',
            (string) \stream_get_contents($output, null, 0)
        );
    }

    public function testJwtTokenNullIfAuthorizationHeaderNotSet(): void
    {
        $decoder = new BearerTokenDecoder($this->createFirebaseJwtDriver());

        self::assertNull($decoder->decode($this->createRequest()));
    }

    public function testJwtTokenNullIfDoesntStartWithBearer(): void
    {
        $decoder = new BearerTokenDecoder($this->createFirebaseJwtDriver());

        self::assertNull($decoder->decode($this->createRequest([
            'HTTP_AUTHORIZATION' => 'SomethingElse',
        ])));
    }

    public function testJwtTokenReturnNullIfUnableToDecodeToken(): void
    {
        $jwtDriver = $this->createFirebaseJwtDriver(null, 'different-key', null, 2);

        $token = new BearerTokenDecoder($jwtDriver)
            ->decode($this->createRequest([
                'HTTP_AUTHORIZATION' => 'Bearer ' . $this->createToken(),
            ]));

        self::assertNull($token);
    }
}
