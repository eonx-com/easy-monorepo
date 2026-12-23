<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\SymfonySecurity\Voter;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use PHPUnit\Framework\Attributes\DataProvider;

final class ProviderVoterTest extends AbstractApplicationTestCase
{
    /**
     * @see testProviderVoter
     */
    public static function provideProviderVoterData(): iterable
    {
        yield 'Provider of the security context' => [
            'apiKey' => ApiKeySecurityContextConfigurator::API_KEY_FULL,
            'providerId' => 'some-provider-id',
            'expectedGranted' => true,
        ];

        yield 'Another provider' => [
            'apiKey' => ApiKeySecurityContextConfigurator::API_KEY_FULL,
            'providerId' => 'another-provider-id',
            'expectedGranted' => false,
        ];

        yield 'No provider in the security context' => [
            'apiKey' => ApiKeySecurityContextConfigurator::API_KEY_NOT_SYMFONY_USER,
            'providerId' => 'some-provider-id',
            'expectedGranted' => false,
        ];
    }

    #[DataProvider('provideProviderVoterData')]
    public function testProviderVoter(string $apiKey, string $providerId, bool $expectedGranted): void
    {
        $response = self::requestWithApiKey(self::createClient(), '/api/providers/' . $providerId, $apiKey);

        self::assertSame([
            'granted' => $expectedGranted,
        ], self::decodeResponse($response));
    }
}
