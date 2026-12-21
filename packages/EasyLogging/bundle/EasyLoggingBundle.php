<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Bundle;

use EonX\EasyLogging\Bundle\CompilerPass\ConfigureBugsnagMonologHandlerCompilerPass;
use EonX\EasyLogging\Bundle\CompilerPass\ValidateLoggerFactoryServicesCompilerPass;
use EonX\EasyLogging\Bundle\CompilerPass\ValidateSensitiveDataSanitizerCompilerPass;
use EonX\EasyLogging\Bundle\Enum\BundleParam;
use EonX\EasyLogging\Bundle\Enum\ConfigParam;
use EonX\EasyLogging\Bundle\Enum\ConfigServiceId;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class EasyLoggingBundle extends AbstractBundle
{
    public function __construct()
    {
        $this->path = \realpath(__DIR__);
    }

    public function build(ContainerBuilder $container): void
    {
        $container
            ->addCompilerPass(new ValidateLoggerFactoryServicesCompilerPass())
            ->addCompilerPass(new ValidateSensitiveDataSanitizerCompilerPass())
            ->addCompilerPass(
                new ConfigureBugsnagMonologHandlerCompilerPass(),
                PassConfig::TYPE_BEFORE_OPTIMIZATION,
                1
            );
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->import('config/definition.php');
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($this->isBundleEnabled('MonologBundle', $builder) === false) {
            throw new LogicException(
                'EasyLoggingBundle requires symfony/monolog-bundle: install it (composer require '
                . 'symfony/monolog-bundle) and register MonologBundle so it owns the "logger" service.'
            );
        }

        $container->import('config/services.php');

        $params = $container->parameters();

        $params->set(ConfigParam::SensitiveDataSanitizerEnabled->value, $config['sensitive_data_sanitizer']['enabled']);

        if ($config['sensitive_data_sanitizer']['enabled']) {
            // The sanitizer service itself is validated by ValidateSensitiveDataSanitizerCompilerPass once all
            // extensions are loaded
            $container->import('config/sensitive_data_sanitizer.php');
        }

        $params->set(ConfigParam::BugsnagHandlerEnabled->value, $config['bugsnag_handler']['enabled']);

        if ($config['bugsnag_handler']['enabled']) {
            $params->set(ConfigParam::BugsnagHandlerChannels->value, $config['bugsnag_handler']['channels']);
            $params->set(ConfigParam::BugsnagHandlerLevel->value, $config['bugsnag_handler']['level']);

            $container->import('config/bugsnag_handler.php');
        }
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        if ($this->isBundleEnabled('MonologBundle', $builder) === false
            || $this->isBugsnagHandlerNameUsedByOtherHandlerType($builder)) {
            return;
        }

        $builder->prependExtensionConfig('monolog', [
            'handlers' => [
                BundleParam::BugsnagHandlerName->value => [
                    'id' => ConfigServiceId::BugsnagMonologHandler->value,
                    'type' => 'service',
                ],
            ],
        ]);
    }

    private function isBugsnagHandlerNameUsedByOtherHandlerType(ContainerBuilder $builder): bool
    {
        foreach ($builder->getExtensionConfig('monolog') as $config) {
            $handlers = \is_array($config) ? $config['handlers'] ?? null : null;
            $handler = \is_array($handlers) ? $handlers[BundleParam::BugsnagHandlerName->value] ?? null : null;
            $type = \is_array($handler) ? $handler['type'] ?? null : null;

            if ($type !== null && $type !== 'service') {
                return true;
            }
        }

        return false;
    }

    private function isBundleEnabled(string $bundleName, ContainerBuilder $builder): bool
    {
        /** @var array $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        return isset($bundles[$bundleName]);
    }
}
