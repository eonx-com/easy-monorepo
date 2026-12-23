<?php
declare(strict_types=1);

namespace EonX\EasyApiToken\Tests\Unit\Common\Factory;

use EonX\EasyApiToken\Common\Decoder\ApiKeyDecoder;
use EonX\EasyApiToken\Common\Decoder\BasicAuthDecoder;
use EonX\EasyApiToken\Common\Driver\HashedApiKeyDriver;
use EonX\EasyApiToken\Common\Exception\InvalidConfigurationException;
use EonX\EasyApiToken\Common\Exception\InvalidDefaultDecoderException;
use EonX\EasyApiToken\Common\Factory\ApiTokenDecoderFactory;
use EonX\EasyApiToken\Tests\Stub\Provider\ConfigurableDecoderProviderStub;
use EonX\EasyApiToken\Tests\Unit\AbstractUnitTestCase;
use stdClass;

final class ApiTokenDecoderFactoryTest extends AbstractUnitTestCase
{
    public function testBuildIgnoresInvalidProviders(): void
    {
        $decoder = new BasicAuthDecoder('basic');
        $sut = new ApiTokenDecoderFactory(
            [new stdClass(), new ConfigurableDecoderProviderStub([$decoder])],
            new HashedApiKeyDriver()
        );

        $result = $sut->build('basic');

        self::assertSame($decoder, $result);
    }

    public function testBuildReturnsEachDecoderOfProvider(): void
    {
        $firstDecoder = new BasicAuthDecoder('first');
        $secondDecoder = new BasicAuthDecoder('second');
        $sut = new ApiTokenDecoderFactory(
            [new ConfigurableDecoderProviderStub([$firstDecoder, $secondDecoder])],
            new HashedApiKeyDriver()
        );

        $firstResult = $sut->build('first');
        $secondResult = $sut->build('second');

        self::assertSame($firstDecoder, $firstResult);
        self::assertSame($secondDecoder, $secondResult);
    }

    public function testBuildSetsHashedApiKeyDriverOnApiKeyDecoder(): void
    {
        $hashedApiKeyDriver = new HashedApiKeyDriver();
        $sut = new ApiTokenDecoderFactory(
            [new ConfigurableDecoderProviderStub([new ApiKeyDecoder('api-key')])],
            $hashedApiKeyDriver
        );
        $request = $this->createRequest([
            'HTTP_AUTHORIZATION' => 'Basic ' . \base64_encode($hashedApiKeyDriver->encode('some-id', 'some-secret')),
        ]);

        $result = $sut->build('api-key')
            ->decode($request);

        self::assertSame([
            'id' => 'some-id',
            'secret' => 'some-secret',
            'version' => 'v1',
        ], $result?->getPayload());
    }

    public function testBuildThrowsWhenDefaultDecoderIsNotConfigured(): void
    {
        $sut = new ApiTokenDecoderFactory(
            [new ConfigurableDecoderProviderStub([new BasicAuthDecoder('basic')], 'missing')],
            new HashedApiKeyDriver()
        );

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('No decoder configured for key: "missing".');

        $sut->build();
    }

    public function testBuildThrowsWithoutDefaultDecoder(): void
    {
        $sut = new ApiTokenDecoderFactory(
            [new ConfigurableDecoderProviderStub([new BasicAuthDecoder('basic')])],
            new HashedApiKeyDriver()
        );

        $this->expectException(InvalidDefaultDecoderException::class);
        $this->expectExceptionMessage('No default decoder set');

        $sut->build();
    }

    public function testBuildUsesDefaultDecoderOfProviderWithHighestPriorityValue(): void
    {
        $decoder = new ApiKeyDecoder('api-key');
        $sut = new ApiTokenDecoderFactory(
            [
                new ConfigurableDecoderProviderStub([$decoder], 'api-key', 10),
                new ConfigurableDecoderProviderStub([new BasicAuthDecoder('basic')], 'basic', 5),
            ],
            new HashedApiKeyDriver()
        );

        $result = $sut->build();

        self::assertSame($decoder, $result);
    }
}
