<?php
declare(strict_types=1);

namespace EonX\EasyNotification\Tests\Unit\Provider;

use EonX\EasyNotification\Provider\ConfigProvider;
use EonX\EasyNotification\Tests\Unit\AbstractUnitTestCase;
use Nette\Utils\Json;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ConfigProviderTest extends AbstractUnitTestCase
{
    public function testHydrateConfigFromHttpResponse(): void
    {
        $defaultConfig = static::$defaultConfig;
        $responses = [new MockResponse(Json::encode($defaultConfig))];
        $httpClient = new MockHttpClient($responses);

        $configProvider = new ConfigProvider('https://api.com', $httpClient);
        $config = $configProvider->provide('my-api-key', $defaultConfig['externalId']);

        self::assertEquals($defaultConfig['algorithm'], $config->getAlgorithm());
        self::assertEquals($defaultConfig['externalId'], $config->getProviderExternalId());
        self::assertEquals($defaultConfig['queueRegion'], $config->getQueueRegion());
        self::assertEquals($defaultConfig['queueUrl'], $config->getQueueUrl());
        self::assertEquals($defaultConfig['secret'], $config->getSecret());
    }

    public function testProvideAddsApiKeyAndApiUrlToConfig(): void
    {
        $response = new MockResponse(Json::encode([
            'algorithm' => 'sha256',
            'externalId' => 'some-provider',
            'queueRegion' => 'ap-southeast-2',
            'queueUrl' => 'https://some-queue-url.com',
            'secret' => 'some-secret',
        ]));
        $sut = new ConfigProvider('https://some-api-url.com/', new MockHttpClient([$response]));

        $result = $sut->provide('some-api-key', 'some-provider');

        self::assertSame('https://some-api-url.com/providers/some-provider', $response->getRequestUrl());
        self::assertSame('some-api-key', $result->getApiKey());
        self::assertSame('https://some-api-url.com/', $result->getApiUrl());
    }
}
