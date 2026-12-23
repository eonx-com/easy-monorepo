<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\EasyBugsnag\Configurator;

use Bugsnag\Client;
use Bugsnag\Configuration;
use EonX\EasyApiToken\Common\ValueObject\ApiKey;
use EonX\EasySecurity\Authorization\Provider\AuthorizationMatrixProvider;
use EonX\EasySecurity\Common\Context\SecurityContextInterface;
use EonX\EasySecurity\Common\Factory\SecurityContextFactory;
use EonX\EasySecurity\Common\Resolver\SecurityContextResolver;
use EonX\EasySecurity\EasyBugsnag\Configurator\SecurityContextClientConfigurator;
use EonX\EasySecurity\Tests\Stub\Entity\ProviderStub;
use EonX\EasySecurity\Tests\Stub\Entity\UserStub;
use EonX\EasySecurity\Tests\Stub\Factory\AuthorizationMatrixFactoryStub;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use RuntimeException;

final class SecurityContextClientConfiguratorTest extends AbstractUnitTestCase
{
    public function testGetPriority(): void
    {
        $configurator = new SecurityContextClientConfigurator(
            new SecurityContextResolver(new AuthorizationMatrixFactoryStub(), new SecurityContextFactory()),
            15
        );

        self::assertSame(15, $configurator->getPriority());
    }

    public function testItHashesTokenAndNeverExposesRawCredential(): void
    {
        $rawToken = 'super-secret-api-key';

        $payload = self::notify(static function (SecurityContextInterface $context) use (
            $rawToken,
        ): SecurityContextInterface {
            $context->setToken(new ApiKey($rawToken));

            return $context;
        });

        self::assertSame([
            'token' => [
                'class' => ApiKey::class,
                'original_hash' => \hash('sha256', $rawToken),
            ],
        ], self::getSecurityMetaData($payload));
    }

    public function testItSendsErrorOfSecurityContextResolution(): void
    {
        $payload = self::notify(static function (): never {
            throw new RuntimeException('some-error');
        });

        $security = self::getSecurityMetaData($payload);
        self::assertSame('Error thrown during security context resolution', $security['message']);
        self::assertSame(RuntimeException::class, $security['error_details']['class']);
        self::assertSame('some-error', $security['error_details']['message']);
    }

    public function testItSendsRolesPermissionsProviderAndUser(): void
    {
        $payload = self::notify(static function (SecurityContextInterface $context): SecurityContextInterface {
            $context->setAuthorizationMatrix(
                new AuthorizationMatrixProvider(['some-role', 'another-role'], [])
            );
            $context->setRoles(['some-role', 'another-role']);
            $context->addPermissions(['some-permission', 'another-permission']);
            $context->setProvider(new ProviderStub('some-provider-id'));
            $context->setUser(new UserStub('some-user'));

            return $context;
        });

        self::assertSame([
            'roles' => ['some-role', 'another-role'],
            'permissions' => ['some-permission', 'another-permission'],
            'provider' => [
                'class' => ProviderStub::class,
                'id' => 'some-provider-id',
            ],
            'user' => [
                'class' => UserStub::class,
                'id' => 'some-user',
            ],
        ], self::getSecurityMetaData($payload));
    }

    private static function getSecurityMetaData(string $payload): array
    {
        /** @var array $data */
        $data = \json_decode($payload, true, flags: \JSON_THROW_ON_ERROR);

        return $data['events'][0]['metaData']['security'];
    }

    private static function notify(callable $securityContextConfigurator): string
    {
        $configuration = new Configuration('some-bugsnag-api-key');
        $configuration->setBatchSending(false);
        $mockHandler = new MockHandler([new Response()]);
        $client = new Client($configuration, null, new GuzzleClient(['handler' => $mockHandler]));
        $securityContextResolver = new SecurityContextResolver(
            new AuthorizationMatrixFactoryStub(),
            new SecurityContextFactory()
        );
        $securityContextResolver->setConfigurator($securityContextConfigurator);
        new SecurityContextClientConfigurator($securityContextResolver)
            ->configure($client);

        $client->notifyError('some-error-name', 'some-error-message');

        return (string) $mockHandler->getLastRequest()
            ?->getBody();
    }
}
