<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Bundle;

use EasyCorp\Bundle\EasyAdminBundle\EventListener\AdminRouterSubscriber;
use EonX\EasyServerless\Bundle\CompilerPass\AppMetricLoggerFallbackCompilerPass;
use EonX\EasyServerless\Bundle\CompilerPass\DecoratePathPackagesToUseUrlCompilerPass;
use EonX\EasyServerless\Bundle\CompilerPass\PersistentSystemCacheCompilerPass;
use EonX\EasyServerless\Bundle\Enum\ConfigParam;
use EonX\EasyServerless\Bundle\Enum\ConfigTag;
use EonX\EasyServerless\Health\Checker\HealthCheckerInterface;
use EonX\EasyServerless\State\Checker\StateCheckerInterface;
use Monolog\Logger;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class EasyServerlessBundle extends AbstractBundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container
            // Must run after LoggerPass (-32) which registers the default application logger when there is none
            ->addCompilerPass(new AppMetricLoggerFallbackCompilerPass(), priority: -33)
            ->addCompilerPass(new DecoratePathPackagesToUseUrlCompilerPass())
            // Must run after CachePoolPass (32) adds the "kernel.reset" tags, and before ResettableServicePass (-32)
            // collects them into "services_resetter"
            ->addCompilerPass(new PersistentSystemCacheCompilerPass(), priority: -31);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->import('config/definition.php');
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container
            ->parameters()
            ->set(ConfigParam::AppMetricNamespace->value, $config['app_metric']['namespace'])
            ->set(ConfigParam::AssetsSeparateDomainEnabled->value, $config['assets_separate_domain']['enabled'])
            ->set(ConfigParam::AssetsSeparateDomainUrl->value, $config['assets_separate_domain']['url']);

        $builder
            ->registerForAutoconfiguration(HealthCheckerInterface::class)
            ->addTag(ConfigTag::HealthChecker->value);

        $builder
            ->registerForAutoconfiguration(StateCheckerInterface::class)
            ->addTag(ConfigTag::StateChecker->value);

        $container->import('config/services.php');

        if ($config['app_metric']['enabled']) {
            $container->import('config/app_metric.php');
        }

        if ($config['console']['enabled']) {
            $container->import('config/console.php');
        }

        if ($config['datadog']['enabled']) {
            $container->import('config/datadog.php');
        }

        if ($config['health']['enabled']) {
            $container->import('config/health.php');
        }

        if ($config['security_headers']['enabled']) {
            $container->import('config/security_headers.php');
        }

        $stateChecksEnabled = $config['state']['enabled'] && $config['state']['check'];

        if ($stateChecksEnabled) {
            $container->import('config/state.php');
        }

        // Only EasyAdmin 4.21+ keeps the pretty URLs state in AdminRouterSubscriber, it is stateless since 5.0
        if ($this->isBundleEnabled('EasyAdminBundle', $builder)
            && \property_exists(AdminRouterSubscriber::class, 'requestAlreadyProcessedAsPrettyUrl')) {
            $container->import('config/easy_admin.php');
        }

        if ($this->isBundleEnabled('EasyBugsnagBundle', $builder)) {
            $container->import('config/easy_bugsnag.php');
        }

        if ($this->isBundleEnabled('EasyLockBundle', $builder) && $config['easy_lock']['enabled']) {
            $container
                ->parameters()
                ->set(ConfigParam::EasyLockTtlMarginSeconds->value, $config['easy_lock']['ttl_margin_seconds']);

            $container->import('config/easy_lock.php');
        }

        if ($this->isBundleEnabled('EasyPaginationBundle', $builder)) {
            $container->import('config/easy_pagination.php');
        }

        if ($this->isBundleEnabled('DoctrineBundle', $builder)) {
            $container->import('config/doctrine.php');
        }

        if ($this->isBundleEnabled('BrefMessengerBundle', $builder)) {
            $container->import('config/messenger.php');

            if ($config['sqs']['reset_services']['enabled']) {
                $container->import('config/sqs_reset_services.php');
            }

            if ($stateChecksEnabled) {
                $container->import('config/messenger_state_checker.php');
            }
        }

        if (\class_exists(Logger::class) && $config['monolog']['enabled']) {
            $container->import('config/monolog.php');
        }
    }

    private function isBundleEnabled(string $bundleName, ContainerBuilder $builder): bool
    {
        /** @var array $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        return isset($bundles[$bundleName]);
    }
}
