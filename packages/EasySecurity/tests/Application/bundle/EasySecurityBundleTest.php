<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\Bundle;

use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use Symfony\Component\DependencyInjection\Exception\LogicException;

final class EasySecurityBundleTest extends AbstractApplicationTestCase
{
    /**
     * @see packages/EasySecurity/tests/Fixture/app/config/packages/test_default_configurators_disabled/easy_security.php
     */
    public function testDefaultConfiguratorsAreNotRegisteredWhenDisabled(): void
    {
        $client = self::createClient([
            'environment' => 'test_default_configurators_disabled',
        ]);

        $response = self::requestWithApiKey($client, '/api/user', ApiKeySecurityContextConfigurator::API_KEY_FULL);

        self::assertSame(401, $response->getStatusCode());
    }

    public function testEasyBugsnagIntegrationThrowsExceptionWithoutEasyBugsnagBundle(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('EasyBugsnagBundle is required to enable EasyBugsnag integration.');

        self::bootKernel([
            'environment' => 'test_easy_bugsnag_bundle_missing',
        ]);
    }
}
