<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Common\Resolver;

use EonX\EasySecurity\Common\Context\SecurityContextInterface;
use EonX\EasySecurity\Common\Factory\SecurityContextFactory;
use EonX\EasySecurity\Common\Resolver\SecurityContextResolver;
use EonX\EasySecurity\Tests\Stub\Entity\UserStub;
use EonX\EasySecurity\Tests\Stub\Factory\AuthorizationMatrixFactoryStub;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

final class SecurityContextResolverTest extends AbstractUnitTestCase
{
    private TestHandler $logHandler;

    private SecurityContextResolver $sut;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logHandler = new TestHandler();
        $this->sut = new SecurityContextResolver(
            new AuthorizationMatrixFactoryStub(),
            new SecurityContextFactory(),
            new Logger('test', [$this->logHandler])
        );
    }

    public function testResetForgetsConfiguratorAndContext(): void
    {
        $this->sut->setConfigurator(self::createConfigurator('some-user'));
        $firstContext = $this->sut->resolveContext();

        $this->sut->reset();

        self::assertSame('some-user', $firstContext->getUser()?->getUserIdentifier());
        self::assertNull($this->sut->resolveContext()->getUser());
    }

    public function testResolveContextLogsMissingConfigurator(): void
    {
        $context = $this->sut->resolveContext();

        self::assertNull($context->getUser());
        self::assertTrue($context->getAuthorizationMatrix()->isRole('role'));
        self::assertTrue($this->logHandler->hasInfoThatContains('No security context configurator set on'));
    }

    public function testResolveContextReturnsSameContext(): void
    {
        $this->sut->setConfigurator(self::createConfigurator('some-user'));

        $firstContext = $this->sut->resolveContext();
        $secondContext = $this->sut->resolveContext();

        self::assertSame($firstContext, $secondContext);
        self::assertSame([], $this->logHandler->getRecords());
    }

    public function testSetConfiguratorReplacesResolvedContext(): void
    {
        $this->sut->setConfigurator(self::createConfigurator('some-user'));
        $firstContext = $this->sut->resolveContext();

        $this->sut->setConfigurator(self::createConfigurator('another-user'));

        self::assertSame('some-user', $firstContext->getUser()?->getUserIdentifier());
        self::assertSame('another-user', $this->sut->resolveContext()->getUser()?->getUserIdentifier());
    }

    private static function createConfigurator(string $userIdentifier): callable
    {
        return static function (SecurityContextInterface $context) use ($userIdentifier): SecurityContextInterface {
            $context->setUser(new UserStub($userIdentifier));

            return $context;
        };
    }
}
