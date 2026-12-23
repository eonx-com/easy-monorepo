<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Stub\Kernel;

use Doctrine\DBAL\Connection;
use EonX\EasyBatch\Bundle\EasyBatchBundle;
use EonX\EasyBatch\Tests\Stub\ConnectionFactory\DoctrineDbalConnectionFactoryStub;
use EonX\EasyBatch\Tests\Stub\MessageBus\MessageBusStub;
use EonX\EasyEncryption\Bundle\EasyEncryptionBundle;
use EonX\EasyEventDispatcher\Bundle\EasyEventDispatcherBundle;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyRandom\Bundle\EasyRandomBundle;
use EonX\EasyTest\EasyEventDispatcher\Dispatcher\EventDispatcherStub;
use Psr\Container\ContainerInterface;
use stdClass;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcher as SymfonyEventDispatcher;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Transport\Serialization\PhpSerializer;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface as SymfonyEventDispatcherInterface;

final class KernelStub extends Kernel implements CompilerPassInterface
{
    /**
     * @param string[] $configs
     */
    public function __construct(
        string $environment,
        bool $debug,
        private readonly array $configs = [],
    ) {
        parent::__construct($environment, $debug);
    }

    public function process(ContainerBuilder $container): void
    {
        $container->setAlias(ContainerInterface::class, 'service_container');
        $container->setDefinition(
            SymfonyEventDispatcherInterface::class,
            new Definition(SymfonyEventDispatcher::class)
        );
        $container->setDefinition(
            EventDispatcherStub::class,
            new Definition(EventDispatcherStub::class)
                ->setDecoratedService(SymfonyEventDispatcherInterface::class)
                ->setArgument('$decorated', new Reference('.inner'))
        );
        $container->setDefinition(LockerInterface::class, new Definition(stdClass::class));
        $container->setDefinition(MessageBusInterface::class, new Definition(MessageBusStub::class));
        $container->setDefinition(
            'messenger.transport.native_php_serializer',
            new Definition(PhpSerializer::class)
        );

        $container->setDefinition(
            Connection::class,
            new Definition(Connection::class)->setFactory([DoctrineDbalConnectionFactoryStub::class, 'create'])
        );

        foreach ($container->getDefinitions() as $definition) {
            $definition->setPublic(true);
        }

        foreach ($container->getAliases() as $alias) {
            $alias->setPublic(true);
        }
    }

    /**
     * @return iterable<\Symfony\Component\HttpKernel\Bundle\BundleInterface>
     */
    public function registerBundles(): iterable
    {
        yield new EasyBatchBundle();
        yield new EasyEncryptionBundle();
        yield new EasyEventDispatcherBundle();
        yield new EasyRandomBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        foreach ($this->configs as $config) {
            $loader->load($config);
        }
    }

    protected function getKernelParameters(): array
    {
        return [
            ...parent::getKernelParameters(),
            'kernel.secret' => 'kernel-secret',
        ];
    }
}
