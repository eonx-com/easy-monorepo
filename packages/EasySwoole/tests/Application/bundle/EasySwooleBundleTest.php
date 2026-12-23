<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Bundle;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandlerInterface;
use EonX\EasyEventDispatcher\Dispatcher\EventDispatcherInterface;
use EonX\EasySwoole\Common\Checker\RequestLimitsChecker;
use EonX\EasySwoole\Common\Listener\AccessLogListener;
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
