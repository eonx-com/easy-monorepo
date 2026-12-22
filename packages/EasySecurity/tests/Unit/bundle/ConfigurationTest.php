<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Unit\Bundle;

use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasySecurity\Bundle\EasySecurityBundle;
use EonX\EasySecurity\EasyBugsnag\Configurator\SecurityContextClientConfigurator;
use EonX\EasySecurity\SymfonySecurity\Voter\RoleVoter;
use EonX\EasySecurity\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class ConfigurationTest extends AbstractUnitTestCase
{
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

    public function testEasyBugsnagConfiguratorIsNotRegisteredWhenDisabled(): void
    {
        $container = self::loadExtension([
            'easy_bugsnag' => false,
        ]);

        self::assertFalse($container->hasDefinition(SecurityContextClientConfigurator::class));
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
