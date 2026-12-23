<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\Common\DataCollector;

use EonX\EasyApiToken\Common\ValueObject\ApiKey;
use EonX\EasySecurity\Common\Configurator\ApiTokenConfigurator;
use EonX\EasySecurity\Common\DataCollector\SecurityContextDataCollector;
use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use EonX\EasySecurity\Tests\Fixture\App\Entity\SymfonyUser;
use EonX\EasySecurity\Tests\Fixture\App\Provider\AnotherPermissionsProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\AnotherRolesProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\SomePermissionsProvider;
use EonX\EasySecurity\Tests\Fixture\App\Provider\SomeRolesProvider;
use EonX\EasySecurity\Tests\Stub\Entity\ProviderStub;
use ReflectionClass;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class SecurityContextDataCollectorTest extends AbstractApplicationTestCase
{
    public function testItCollectsAuthorizationMatrixProviders(): void
    {
        $collector = self::collect(self::createClient(), ApiKeySecurityContextConfigurator::API_KEY_FULL);

        self::assertSame([
            [
                'class' => AnotherRolesProvider::class,
                'filename' => new ReflectionClass(AnotherRolesProvider::class)->getFileName(),
            ],
            [
                'class' => SomeRolesProvider::class,
                'filename' => new ReflectionClass(SomeRolesProvider::class)->getFileName(),
            ],
        ], $collector->getRolesProviders());
        self::assertSame([
            [
                'class' => AnotherPermissionsProvider::class,
                'filename' => new ReflectionClass(AnotherPermissionsProvider::class)->getFileName(),
            ],
            [
                'class' => SomePermissionsProvider::class,
                'filename' => new ReflectionClass(SomePermissionsProvider::class)->getFileName(),
            ],
        ], $collector->getPermissionsProviders());
        self::assertSame(
            ['some:viewer', 'some:manager'],
            \array_keys($collector->getAuthorizationMatrix()->getRoles())
        );
        self::assertSame(
            ['document:read', 'report:write', 'report:read'],
            \array_keys($collector->getAuthorizationMatrix()->getPermissions())
        );
    }

    public function testItCollectsConfiguratorsInExecutionOrder(): void
    {
        $collector = self::collect(self::createClient(), ApiKeySecurityContextConfigurator::API_KEY_FULL);

        self::assertSame([
            [
                'class' => ApiTokenConfigurator::class,
                'filename' => new ReflectionClass(ApiTokenConfigurator::class)->getFileName(),
                'priority' => -100,
            ],
            [
                'class' => ApiKeySecurityContextConfigurator::class,
                'filename' => new ReflectionClass(ApiKeySecurityContextConfigurator::class)->getFileName(),
                'priority' => 0,
            ],
        ], $collector->getSecurityContextConfigurators());
    }

    public function testItCollectsEmptySecurityContext(): void
    {
        $collector = self::collect(self::createClient());

        self::assertSame([], $collector->getPermissions());
        self::assertSame([], $collector->getRoles());
        self::assertNull($collector->getProvider());
        self::assertNull($collector->getToken());
        self::assertNull($collector->getUser());
    }

    /**
     * @see packages/EasySecurity/tests/Fixture/app/config/services_test_custom_authorization_matrix_factory.php
     */
    public function testItCollectsNoProvidersOfCustomAuthorizationMatrixFactory(): void
    {
        $collector = self::collect(self::createClient([
            'environment' => 'test_custom_authorization_matrix_factory',
        ]), ApiKeySecurityContextConfigurator::API_KEY_FULL);

        self::assertSame([], $collector->getRolesProviders());
        self::assertSame([], $collector->getPermissionsProviders());
        self::assertSame(['some-custom-role'], \array_keys($collector->getAuthorizationMatrix()->getRoles()));
    }

    public function testItCollectsSecurityContext(): void
    {
        $collector = self::collect(self::createClient(), ApiKeySecurityContextConfigurator::API_KEY_FULL);

        self::assertSame(['document:read'], \array_keys($collector->getPermissions()));
        self::assertSame(['some:manager'], \array_keys($collector->getRoles()));
        self::assertEquals(new ProviderStub('some-provider-id'), $collector->getProvider());
        self::assertEquals(new ApiKey(ApiKeySecurityContextConfigurator::API_KEY_FULL), $collector->getToken());
        self::assertEquals(new SymfonyUser('some-symfony-user'), $collector->getUser());
    }

    private static function collect(KernelBrowser $client, ?string $apiKey = null): SecurityContextDataCollector
    {
        $client->enableProfiler();
        self::requestWithApiKey($client, '/api/user', $apiKey);
        $profile = $client->getProfile();

        self::assertNotFalse($profile);
        self::assertNotNull($profile);

        /** @var \EonX\EasySecurity\Common\DataCollector\SecurityContextDataCollector $collector */
        $collector = $profile->getCollector(SecurityContextDataCollector::class);

        return $collector;
    }
}
