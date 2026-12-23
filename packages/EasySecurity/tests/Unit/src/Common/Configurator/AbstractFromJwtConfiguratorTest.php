<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Common\Configurator;

use EonX\EasyApiToken\Common\ValueObject\ApiKey;
use EonX\EasyApiToken\Common\ValueObject\ApiTokenInterface;
use EonX\EasyApiToken\Common\ValueObject\Jwt;
use EonX\EasySecurity\Common\Context\SecurityContext;
use EonX\EasySecurity\Common\Resolver\JwtClaimResolver;
use EonX\EasySecurity\Tests\Stub\Configurator\PermissionsFromJwtConfiguratorStub;
use EonX\EasySecurity\Tests\Stub\Configurator\UserFromJwtConfiguratorStub;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

final class AbstractFromJwtConfiguratorTest extends AbstractUnitTestCase
{
    /**
     * @see testConfigureWithClaim
     */
    public static function provideConfigureWithClaimData(): iterable
    {
        yield 'Token with claim' => [
            'token' => new Jwt(['sub' => 'some-user'], 'some-jwt'),
            'expectedUserIdentifier' => 'some-user',
        ];

        yield 'Token without claim' => [
            'token' => new Jwt([], 'some-jwt'),
            'expectedUserIdentifier' => 'some-default-user',
        ];

        yield 'Token is not JWT' => [
            'token' => new ApiKey('some-api-key'),
            'expectedUserIdentifier' => null,
        ];
    }

    #[DataProvider('provideConfigureWithClaimData')]
    public function testConfigureWithClaim(ApiTokenInterface $token, ?string $expectedUserIdentifier): void
    {
        $context = new SecurityContext();
        $context->setToken($token);

        new UserFromJwtConfiguratorStub('some-main-claim')
            ->configure($context, new Request());

        self::assertSame($expectedUserIdentifier, $context->getUser()?->getUserIdentifier());
    }

    public function testConfigureWithDefaultOfMainClaim(): void
    {
        $context = new SecurityContext();
        $context->setToken(new Jwt([], 'some-jwt'));

        new PermissionsFromJwtConfiguratorStub('some-main-claim')
            ->configure($context, new Request());

        self::assertSame(['some-default-permission'], \array_keys($context->getPermissions()));
    }

    public function testConfigureWithGivenClaimFetcher(): void
    {
        $context = new SecurityContext();
        $context->setToken(new Jwt([], 'some-jwt'));
        $logHandler = new TestHandler();
        $configurator = new UserFromJwtConfiguratorStub('some-main-claim');
        $configurator->setJwtClaimFetcher(new JwtClaimResolver(new Logger('test', [$logHandler])));

        $configurator->configure($context, new Request());

        self::assertTrue($logHandler->hasInfoThatContains('Exception while getting claim "sub"'));
    }
}
