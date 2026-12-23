<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Unit\Bundle;

use EonX\EasyErrorHandler\Common\Builder\AbstractErrorResponseBuilder;
use EonX\EasyHttpClient\Common\Modifier\RequestDataModifierInterface;
use EonX\EasyLogging\Processor\AbstractSelfConfigProvidingProcessor;
use EonX\EasyRequestId\Bundle\EasyRequestIdBundle;
use EonX\EasyRequestId\Common\Provider\RequestIdProviderInterface;
use EonX\EasyRequestId\EasyErrorHandler\Builder\RequestIdErrorResponseBuilder;
use EonX\EasyRequestId\EasyHttpClient\Modifier\RequestIdRequestDataModifier;
use EonX\EasyRequestId\EasyLogging\Processor\RequestIdProcessor;
use EonX\EasyRequestId\EasyWebhook\Middleware\RequestIdWebhookMiddleware;
use EonX\EasyRequestId\Tests\Stub\Kernel\KernelStub;
use EonX\EasyWebhook\Common\Middleware\AbstractConfigureOnceMiddleware;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Uid\Uuid;

final class EasyRequestIdBundleTest extends AbstractSymfonyTestCase
{
    /**
     * @see testItDoesNotRegisterIntegrationWhenItIsDisabled
     */
    public static function provideDisabledIntegrationData(): iterable
    {
        yield 'EasyErrorHandler' => ['easy_error_handler', RequestIdErrorResponseBuilder::class];
        yield 'EasyHttpClient' => ['easy_http_client', RequestIdRequestDataModifier::class];
        yield 'EasyLogging' => ['easy_logging', RequestIdProcessor::class];
        yield 'EasyWebhook' => ['easy_webhook', RequestIdWebhookMiddleware::class];
    }

    /**
     * @see testItDoesNotRegisterIntegrationWhenItsPackageIsNotInstalled
     */
    public static function provideNotInstalledIntegrationData(): iterable
    {
        yield 'EasyErrorHandler' => [RequestIdErrorResponseBuilder::class, AbstractErrorResponseBuilder::class];
        yield 'EasyHttpClient' => [RequestIdRequestDataModifier::class, RequestDataModifierInterface::class];
        yield 'EasyLogging' => [RequestIdProcessor::class, AbstractSelfConfigProvidingProcessor::class];
        yield 'EasyWebhook' => [RequestIdWebhookMiddleware::class, AbstractConfigureOnceMiddleware::class];
    }

    #[DataProvider('provideDisabledIntegrationData')]
    public function testItDoesNotRegisterIntegrationWhenItIsDisabled(string $configKey, string $service): void
    {
        $container = self::createContainer([
            $configKey => false,
        ]);

        $integrations = [
            RequestIdErrorResponseBuilder::class,
            RequestIdProcessor::class,
            RequestIdRequestDataModifier::class,
            RequestIdWebhookMiddleware::class,
        ];
        self::assertSame(
            \array_values(\array_diff($integrations, [$service])),
            \array_values(\array_filter($integrations, $container->hasDefinition(...)))
        );
    }

    #[DataProvider('provideNotInstalledIntegrationData')]
    #[RunInSeparateProcess]
    public function testItDoesNotRegisterIntegrationWhenItsPackageIsNotInstalled(
        string $service,
        string $dependency,
    ): void {
        self::hideClass($dependency);
        $container = self::createContainer();

        self::assertTrue($container->hasDefinition(RequestIdProviderInterface::class));
        self::assertFalse($container->hasDefinition($service));
    }

    public function testItRegistersIntegrationsWhenTheirPackagesAreInstalled(): void
    {
        $container = self::createContainer();

        self::assertTrue($container->hasDefinition(RequestIdErrorResponseBuilder::class));
        self::assertTrue($container->hasDefinition(RequestIdProcessor::class));
        self::assertTrue($container->hasDefinition(RequestIdRequestDataModifier::class));
        self::assertTrue($container->hasDefinition(RequestIdWebhookMiddleware::class));
    }

    public function testRequestIdProcessorIsRegisteredAsMonologProcessor(): void
    {
        $kernel = new KernelStub([__DIR__ . '/../../Fixture/config/easy_logging.php'], 'test_easy_logging');
        $kernel->boot();
        /** @var \Monolog\Logger $logger */
        $logger = $kernel->getContainer()
            ->get('logger');

        self::assertTrue(\array_any(
            $logger->getProcessors(),
            static fn(callable $processor): bool => $processor instanceof RequestIdProcessor
        ));
    }

    public function testSanity(): void
    {
        $container = $this->getKernel([
            __DIR__ . '/../../Fixture/config/minimal_config.php',
        ])
            ->getContainer();
        $requestIdProvider = $container->get(RequestIdProviderInterface::class);

        self::assertTrue(Uuid::isValid($requestIdProvider->getCorrelationId()));
        self::assertTrue(Uuid::isValid($requestIdProvider->getRequestId()));
    }

    private static function createContainer(?array $config = null): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.environment' => 'test',
        ]));

        new EasyRequestIdBundle()
            ->getContainerExtension()?->load([$config ?? []], $container);

        return $container;
    }
}
