<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Bundle;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface;
use EonX\EasySwoole\Common\Checker\RequestLimitsChecker;
use EonX\EasySwoole\Common\Listener\AccessLogListener;
use EonX\EasySwoole\Common\Listener\ApplicationStateCheckListener;
use EonX\EasySwoole\Common\Listener\ApplicationStateInitListener;
use EonX\EasySwoole\Common\Listener\ApplicationStateResetListener;
use EonX\EasySwoole\Common\Listener\StaticPhpFileListener;
use EonX\EasySwoole\Common\Listener\SwooleDdListener;
use EonX\EasySwoole\Common\Listener\TrustedProxiesListener;
use EonX\EasySwoole\Common\Resetter\SymfonyServicesAppStateResetter;
use EonX\EasySwoole\Doctrine\Checker\ManagersChecker;
use EonX\EasySwoole\Doctrine\Initializer\ManagerConnectionsInitializer;
use EonX\EasySwoole\Doctrine\Resetter\ManagersResetter;
use EonX\EasySwoole\EasyAdmin\Listener\AdminContextAsTwigGlobalListener;
use EonX\EasySwoole\EasyBatch\Resetter\BatchProcessorResetter;
use EonX\EasySwoole\EasyBugsnag\Configurator\SwooleWorkerIdClientConfigurator;
use EonX\EasySwoole\EasyEncryption\Listener\InitAwsCloudHsmEncryptorListener;
use EonX\EasySwoole\EasyLogging\Processor\SwooleWorkerIdProcessor;
use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\KernelEvents;

final class EasySwooleBundleTest extends AbstractApplicationTestCase
{
    private const array FEATURE_SERVICES = [
        AccessLogListener::class,
        AdminContextAsTwigGlobalListener::class,
        InitAwsCloudHsmEncryptorListener::class,
        ManagerConnectionsInitializer::class,
        ManagersChecker::class,
        ManagersResetter::class,
        RequestLimitsChecker::class,
        SwooleWorkerIdProcessor::class,
    ];

    /**
     * @see testEasyPackageIntegrationsDependOnConfig
     */
    public static function provideEasyPackagesEnvironments(): iterable
    {
        yield 'batch processor is not reset' => [
            'environment' => 'easy_packages_batch_processor_not_reset',
            'expectedServices' => [SwooleWorkerIdClientConfigurator::class],
        ];

        yield 'disabled' => [
            'environment' => 'easy_packages_disabled',
            'expectedServices' => [],
        ];

        yield 'enabled by default' => [
            'environment' => 'easy_packages',
            'expectedServices' => [BatchProcessorResetter::class, SwooleWorkerIdClientConfigurator::class],
        ];
    }

    /**
     * @see testListenerHasPriority
     */
    public static function provideListenerPriorities(): iterable
    {
        yield 'admin context' => [
            'eventName' => KernelEvents::REQUEST,
            'listenerClass' => AdminContextAsTwigGlobalListener::class,
            'expectedPriority' => -100,
        ];

        yield 'dump and die' => [
            'eventName' => KernelEvents::EXCEPTION,
            'listenerClass' => SwooleDdListener::class,
            'expectedPriority' => 30000,
        ];

        yield 'state check' => [
            'eventName' => KernelEvents::TERMINATE,
            'listenerClass' => ApplicationStateCheckListener::class,
            'expectedPriority' => -10020,
        ];

        yield 'state initialization' => [
            'eventName' => KernelEvents::REQUEST,
            'listenerClass' => ApplicationStateInitListener::class,
            'expectedPriority' => 50000,
        ];

        yield 'state reset' => [
            'eventName' => KernelEvents::TERMINATE,
            'listenerClass' => ApplicationStateResetListener::class,
            'expectedPriority' => -10000,
        ];

        yield 'static PHP files' => [
            'eventName' => KernelEvents::REQUEST,
            'listenerClass' => StaticPhpFileListener::class,
            'expectedPriority' => 30010,
        ];

        yield 'trusted proxies' => [
            'eventName' => KernelEvents::REQUEST,
            'listenerClass' => TrustedProxiesListener::class,
            'expectedPriority' => 20000,
        ];
    }

    /**
     * @param class-string[] $expectedServices
     */
    #[DataProvider('provideEasyPackagesEnvironments')]
    public function testEasyPackageIntegrationsDependOnConfig(string $environment, array $expectedServices): void
    {
        self::bootKernel(['environment' => $environment]);

        $services = self::getRegisteredServices([
            BatchProcessorResetter::class,
            SwooleWorkerIdClientConfigurator::class,
        ]);

        self::assertSame($expectedServices, $services);
    }

    public function testErrorHandlerAndEventDispatcherArePublic(): void
    {
        $result = self::bootKernel(['environment' => 'easy_error_handler'])
            ->getContainer();

        self::assertTrue($result->has(ErrorHandlerInterface::class));
        self::assertTrue($result->has(EventDispatcherInterface::class));
    }

    public function testFeaturesAreDisabled(): void
    {
        self::bootKernel(['environment' => 'features_disabled']);

        $services = self::getRegisteredServices(self::FEATURE_SERVICES);

        self::assertSame([], $services);
        self::assertNotInstanceOf(SymfonyServicesAppStateResetter::class, self::getService('services_resetter'));
    }

    public function testFeaturesAreEnabledByDefault(): void
    {
        self::bootKernel();

        $services = self::getRegisteredServices(self::FEATURE_SERVICES);

        self::assertSame(self::FEATURE_SERVICES, $services);
        self::assertInstanceOf(SymfonyServicesAppStateResetter::class, self::getService('services_resetter'));
    }

    /**
     * @param class-string $listenerClass
     */
    #[DataProvider('provideListenerPriorities')]
    public function testListenerHasPriority(string $eventName, string $listenerClass, int $expectedPriority): void
    {
        self::bootKernel(['environment' => 'static_php_files']);
        /** @var \Symfony\Component\EventDispatcher\EventDispatcherInterface $eventDispatcher */
        $eventDispatcher = self::getService('event_dispatcher');

        $priorities = [];

        /** @var list<callable> $listeners */
        $listeners = $eventDispatcher->getListeners($eventName);

        foreach ($listeners as $listener) {
            $listenerObject = \is_array($listener) ? $listener[0] : $listener;

            if ($listenerObject instanceof $listenerClass) {
                $priorities[] = $eventDispatcher->getListenerPriority($eventName, $listener);
            }
        }

        self::assertSame([$expectedPriority], $priorities);
    }

    /**
     * @param class-string[] $services
     *
     * @return class-string[]
     */
    private static function getRegisteredServices(array $services): array
    {
        return \array_values(\array_filter(
            $services,
            static fn(string $service): bool => self::getContainer()->has($service)
        ));
    }
}
