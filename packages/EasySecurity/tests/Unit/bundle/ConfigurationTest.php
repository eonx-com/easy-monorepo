<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Bundle;

use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasySecurity\Bundle\EasySecurityBundle;
use EonX\EasySecurity\Common\Configurator\ApiTokenConfigurator;
use EonX\EasySecurity\Common\Resolver\SecurityContextResolverInterface;
use EonX\EasySecurity\EasyBugsnag\Configurator\SecurityContextClientConfigurator;
use EonX\EasySecurity\SymfonySecurity\Resolver\WwwAuthenticateHeaderResolver;
use EonX\EasySecurity\SymfonySecurity\Voter\RoleVoter;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class ConfigurationTest extends AbstractUnitTestCase
{
    /**
     * @see testServiceLogsToSecurityChannel
     */
    public static function provideServiceWithLoggerData(): iterable
    {
        yield 'Security context resolver' => [SecurityContextResolverInterface::class];

        yield 'WWW-Authenticate header resolver' => [WwwAuthenticateHeaderResolver::class];
    }

    public function testDefaultConfig(): void
    {
        /** @var \Symfony\Component\Config\Definition\ConfigurationInterface $configuration */
        $configuration = self::getExtension()->getConfiguration([], new ContainerBuilder());

        $config = new Processor()
            ->processConfiguration($configuration, []);

        self::assertSame([
            'easy_bugsnag' => [
                'enabled' => true,
            ],
            'token_decoder' => null,
            'www_authenticate_header' => [
                'enabled' => true,
                'default_challenge' => 'Bearer',
            ],
            'permissions_locations' => [],
            'roles_locations' => [],
            'voters' => [
                'priority' => 100,
                'permission_voter' => false,
                'provider_voter' => false,
                'role_voter' => false,
            ],
            'default_configurators' => [
                'enabled' => true,
                'priority' => -100,
            ],
            'login_form' => [
                'enabled' => false,
            ],
        ], $config);
    }

    public function testDefaultConfiguratorsAreRegisteredWithConfiguredPriority(): void
    {
        $container = self::loadExtension([
            'default_configurators' => [
                'priority' => 50,
            ],
        ]);

        $priority = $container->getDefinition(ApiTokenConfigurator::class)
            ->getArgument('$priority');
        self::assertSame(
            50,
            $container->getParameterBag()
                ->resolveValue($priority)
        );
    }

    public function testEasyBugsnagConfiguratorIsNotRegisteredWhenDisabled(): void
    {
        $container = self::loadExtension([
            'easy_bugsnag' => false,
        ]);

        self::assertFalse($container->hasDefinition(SecurityContextClientConfigurator::class));
    }

    /**
     * @param class-string $service
     */
    #[DataProvider('provideServiceWithLoggerData')]
    public function testServiceLogsToSecurityChannel(string $service): void
    {
        $container = self::loadExtension([]);

        self::assertSame(
            [['channel' => 'security']],
            $container->getDefinition($service)
                ->getTag('monolog.logger')
        );
    }

    public function testVotersAreRegisteredWithConfiguredPriority(): void
    {
        $container = self::loadExtension([
            'voters' => [
                'priority' => 50,
                'role_voter' => true,
            ],
        ]);

        self::assertSame(
            [['priority' => 50]],
            $container->getDefinition(RoleVoter::class)
                ->getTag('security.voter')
        );
    }

    private static function getExtension(): Extension
    {
        /** @var \Symfony\Component\DependencyInjection\Extension\Extension $extension */
        $extension = new EasySecurityBundle()
            ->getContainerExtension();

        return $extension;
    }

    private static function loadExtension(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.bundles' => [
                'EasyBugsnagBundle' => EasyBugsnagBundle::class,
            ],
            'kernel.environment' => 'test',
        ]));

        self::getExtension()->load([$config], $container);

        return $container;
    }
}
