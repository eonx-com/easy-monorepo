<?php
declare(strict_types=1);

namespace EonX\EasyLock\Bundle;

use EonX\EasyLock\Bundle\CompilerPass\RegisterLockStoreServiceCompilerPass;
use EonX\EasyLock\Bundle\CompilerPass\ReorderMessengerMiddlewareCompilerPass;
use EonX\EasyLock\Bundle\CompilerPass\ValidateLockContentionRetryTransportsCompilerPass;
use EonX\EasyLock\Bundle\Enum\ConfigParam;
use LogicException;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Console\Event\ConsoleSignalEvent;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class EasyLockBundle extends AbstractBundle
{
    public function __construct()
    {
        $this->path = \realpath(__DIR__);
    }

    public function build(ContainerBuilder $container): void
    {
        $container
            ->addCompilerPass(new RegisterLockStoreServiceCompilerPass())
            // -9 to run before easy-async and easy-batch so middleware is after
            // @todo change to -10 in 7.0 to allow adding more middleware in the middle
            ->addCompilerPass(new ReorderMessengerMiddlewareCompilerPass(), priority: -9)
            // Negative priority to run after MessengerPass of Symfony Messenger, which fills the receiver locator
            ->addCompilerPass(new ValidateLockContentionRetryTransportsCompilerPass(), priority: -9);
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->import('config/definition.php');
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container
            ->parameters()
            ->set(ConfigParam::Connection->value, $config['connection']);

        $container->import('config/services.php');

        if ($this->isBundleEnabled('DoctrineBundle', $builder)) {
            $container->import('config/doctrine.php');
        }

        if ($config['refresh_locks_on_keepalive']) {
            if (\class_exists(ConsoleSignalEvent::class) === false) {
                throw new LogicException(
                    'The "easy_lock.refresh_locks_on_keepalive" option requires the "symfony/console" package.'
                );
            }

            $container->import('config/console.php');
        }

        $this->registerMessengerConfiguration($config, $container, $builder);
    }

    private function isBundleEnabled(string $bundleName, ContainerBuilder $builder): bool
    {
        /** @var array $bundles */
        $bundles = $builder->getParameter('kernel.bundles');

        return isset($bundles[$bundleName]);
    }

    private function registerMessengerConfiguration(
        array $config,
        ContainerConfigurator $container,
        ContainerBuilder $builder,
    ): void {
        $container
            ->parameters()
            ->set(
                ConfigParam::MessengerMiddlewareEnabled->value,
                $config['messenger']['middleware']['enabled']
            );

        if ($config['messenger']['middleware']['enabled'] === false) {
            return;
        }

        $container
            ->parameters()
            ->set(
                ConfigParam::MessengerMiddlewareLockNotAcquiredLogLevel->value,
                $config['messenger']['middleware']['lock_not_acquired_log_level']
            );

        $retryConfig = $config['messenger']['middleware']['lock_contention_retry'];
        $parameters = $container->parameters();

        $container->import('config/messenger_middleware.php');

        if ($retryConfig['enabled'] === false) {
            return;
        }

        $parameters
            ->set(ConfigParam::MessengerMiddlewareLockContentionRetryDelay->value, $retryConfig['delay'])
            ->set(ConfigParam::MessengerMiddlewareLockContentionRetryJitter->value, $retryConfig['jitter'])
            ->set(ConfigParam::MessengerMiddlewareLockContentionRetryMaxDelay->value, $retryConfig['max_delay'])
            ->set(ConfigParam::MessengerMiddlewareLockContentionRetryMaxRetries->value, $retryConfig['max_retries'])
            ->set(ConfigParam::MessengerMiddlewareLockContentionRetryMultiplier->value, $retryConfig['multiplier'])
            ->set(ConfigParam::MessengerMiddlewareLockContentionRetryTransports->value, $retryConfig['transports']);

        $container->import('config/messenger_lock_contention_retry.php');
    }
}
