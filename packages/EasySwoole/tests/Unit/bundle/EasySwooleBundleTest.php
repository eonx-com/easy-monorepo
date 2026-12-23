<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Bundle;

use EonX\EasySwoole\Common\Listener\AccessLogListener;
use EonX\EasySwoole\Common\Listener\ApplicationStateCheckListener;
use EonX\EasySwoole\Common\Listener\ApplicationStateResetListener;
use EonX\EasySwoole\Doctrine\Factory\CoroutineConnectionFactory;
use EonX\EasySwoole\EasyLogging\Processor\SwooleWorkerIdProcessor;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;

final class EasySwooleBundleTest extends AbstractSymfonyTestCase
{
    public function testCoroutineConnectionFactoryIsLastDecorator(): void
    {
        $container = new ContainerBuilder();
        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../../bundle/config'));

        $loader->load('doctrine_coroutine_pdo.php');

        $decoratedService = $container->getDefinition(CoroutineConnectionFactory::class)->getDecoratedService();
        self::assertSame('doctrine.dbal.connection_factory', $decoratedService[0] ?? null);
        self::assertSame(-1000, $decoratedService[2] ?? null);
    }

    public function testItSucceedsWhenOptionalPackagesAreNotInstalled(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use Doctrine\Persistence\ManagerRegistry;
            use EasyCorp\Bundle\EasyAdminBundle\Config\Option\EA;
            use EonX\EasyBatch\Common\Processor\BatchProcessor;
            use EonX\EasyBugsnag\Common\Configurator\ClientConfiguratorInterface;
            use EonX\EasyEncryption\Common\Encryptor\EncryptorInterface;
            use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
            use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface;
            use EonX\EasyLogging\Bundle\EasyLoggingBundle;
            use EonX\EasySwoole\Bundle\EasySwooleBundle;
            use EonX\EasySwoole\Tests\Fixture\Autoloader\HiddenClassAutoloader;
            use EonX\EasySwoole\Tests\Stub\Kernel\FrameworkKernelStub;
            use Monolog\Logger;

            HiddenClassAutoloader::register(
                BatchProcessor::class,
                ClientConfiguratorInterface::class,
                EA::class,
                EasyLoggingBundle::class,
                EncryptorInterface::class,
                ErrorHandlerInterface::class,
                EventDispatcherInterface::class,
                Logger::class,
                ManagerRegistry::class
            );
            $kernel = new FrameworkKernelStub(
                getenv('VAR_DIR'),
                [getenv('CONFIG_FILENAME')],
                [new EasySwooleBundle()]
            );

            $kernel->boot();

            echo $kernel->getContainer()->get('app.access_log_listener')::class;
            PHP, [
            'CONFIG_FILENAME' => __DIR__ . '/../../Fixture/config/public_access_log_listener.php',
            'VAR_DIR' => __DIR__ . '/../../../var',
        ]);

        self::assertSame(AccessLogListener::class, $output);
    }

    public function testSanity(): void
    {
        $container = $this->getKernel([__DIR__ . '/../../Fixture/config/default.php'])
            ->getContainer();

        self::assertInstanceOf(
            ApplicationStateCheckListener::class,
            $container->get(ApplicationStateCheckListener::class)
        );
        self::assertInstanceOf(
            ApplicationStateResetListener::class,
            $container->get(ApplicationStateResetListener::class)
        );
    }

    public function testSwooleWorkerIdProcessorIsRegisteredAsMonologProcessor(): void
    {
        /** @var \Monolog\Logger $logger */
        $logger = $this->getKernel([__DIR__ . '/../../Fixture/config/default.php'])
            ->getContainer()
            ->get('logger');

        self::assertTrue(\array_any(
            $logger->getProcessors(),
            static fn(callable $processor): bool => $processor instanceof SwooleWorkerIdProcessor
        ));
    }
}
