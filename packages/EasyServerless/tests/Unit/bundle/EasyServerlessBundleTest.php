<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Bundle;

use Bref\Symfony\Messenger\BrefMessengerBundle;
use EonX\EasyLock\Bundle\EasyLockBundle;
use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Common\Locker\LockerInterface;
use EonX\EasyServerless\AppMetric\Client\AppMetricClient;
use EonX\EasyServerless\AppMetric\Client\AppMetricClientInterface;
use EonX\EasyServerless\AppMetric\Factory\AppMetricLoggerFactory;
use EonX\EasyServerless\Bundle\Enum\ConfigParam;
use EonX\EasyServerless\Bundle\Enum\ConfigServiceId;
use EonX\EasyServerless\Datadog\Listener\PhpRuntimeInfoListener;
use EonX\EasyServerless\Datadog\Tracer\EnvelopeTracer;
use EonX\EasyServerless\EasyLock\Locker\LambdaDeadlineLocker;
use EonX\EasyServerless\Messenger\Listener\ResetServicesListener;
use EonX\EasyServerless\Messenger\SqsHandler\AbstractSqsHandler;
use EonX\EasyServerless\Messenger\SqsHandler\SqsHandler;
use EonX\EasyServerless\Monolog\Processor\PhpSourceProcessor;
use EonX\EasyServerless\State\Listener\CheckStateListener;
use EonX\EasyServerless\Tests\Stub\State\Checker\StateCheckerStub;
use EonX\EasyServerless\Tests\Unit\AbstractSymfonyTestCase;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use Psr\Log\NullLogger;
use ReflectionProperty;

final class EasyServerlessBundleTest extends AbstractSymfonyTestCase
{
    public function testAppMetricClientUsesDedicatedLoggerInsteadOfApplicationLogger(): void
    {
        $container = $this->getKernel()
            ->getContainer();

        $appMetricLogger = $container->get(ConfigServiceId::AppMetricLogger->value);
        $appMetricClient = $container->get(AppMetricClientInterface::class);

        self::assertInstanceOf(Logger::class, $appMetricLogger);
        self::assertSame(AppMetricLoggerFactory::LOGGER_NAME, $appMetricLogger->getName());
        self::assertNotSame($container->get('logger'), $appMetricLogger);
        self::assertSame(
            $appMetricLogger,
            new ReflectionProperty(AppMetricClient::class, 'logger')->getValue($appMetricClient)
        );
    }

    public function testAppMetricClientUsesLoggerOverriddenByApplication(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/app_metric_logger_overridden.php']
        )->getContainer();

        $appMetricLogger = $container->get(ConfigServiceId::AppMetricLogger->value);

        self::assertInstanceOf(NullLogger::class, $appMetricLogger);
        self::assertSame(
            $appMetricLogger,
            new ReflectionProperty(AppMetricClient::class, 'logger')
                ->getValue($container->get(AppMetricClientInterface::class))
        );
    }

    #[IgnoreDeprecations]
    public function testDeprecatedStateCheckFalseRemovesStateChecks(): void
    {
        $this->expectUserDeprecationMessage(
            'Since eonx-com/easy-serverless 7.2: The child node "check" at path "easy_serverless.state" is deprecated.'
            . ' Set "enabled" to false to stop the state checks.'
        );
        $container = $this->getKernel(
            configs: [
                __DIR__ . '/../../Fixture/config/state_checker.php',
                __DIR__ . '/../../Fixture/config/state_check_disabled.php',
            ],
            bundles: [new BrefMessengerBundle()]
        )->getContainer();

        $stateCheckers = new ReflectionProperty(AbstractSqsHandler::class, 'stateCheckers')
            ->getValue($container->get(SqsHandler::class));

        self::assertFalse($container->has(CheckStateListener::class));
        self::assertSame([], $stateCheckers);
    }

    public function testDisableDatadogRemovesEnvelopeTracerFromSqsHandler(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/datadog_disabled.php'],
            bundles: [new BrefMessengerBundle()]
        )->getContainer();
        /** @var \EonX\EasyServerless\Messenger\SqsHandler\SqsHandler $sqsHandler */
        $sqsHandler = $container->get(SqsHandler::class);

        $envelopeTracer = new ReflectionProperty(SqsHandler::class, 'envelopeTracer')->getValue($sqsHandler);

        self::assertNull($envelopeTracer);
    }

    public function testDisableDatadogSucceeds(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/datadog_disabled.php']
        )->getContainer();

        self::assertFalse($container->has(PhpRuntimeInfoListener::class));
        self::assertFalse($container->has(EnvelopeTracer::class));
    }

    public function testDisableEasyLockKeepsLockerOfEasyLock(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/easy_lock_disabled.php'],
            bundles: [new EasyLockBundle()]
        )->getContainer();

        self::assertFalse($container->has(LambdaDeadlineLocker::class));
        self::assertInstanceOf(Locker::class, $container->get(LockerInterface::class));
    }

    public function testDisableMonologSucceeds(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/monolog_disabled.php']
        )->getContainer();

        self::assertFalse($container->has(PhpSourceProcessor::class));
    }

    public function testDisableResetServicesSucceeds(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/sqs_reset_services_disabled.php'],
            bundles: [new BrefMessengerBundle()]
        )->getContainer();

        self::assertFalse($container->has(ResetServicesListener::class));
    }

    public function testDisableStateRemovesStateChecks(): void
    {
        $container = $this->getKernel(
            configs: [
                __DIR__ . '/../../Fixture/config/state_checker.php',
                __DIR__ . '/../../Fixture/config/state_disabled.php',
            ],
            bundles: [new BrefMessengerBundle()]
        )->getContainer();

        $stateCheckers = new ReflectionProperty(AbstractSqsHandler::class, 'stateCheckers')
            ->getValue($container->get(SqsHandler::class));

        self::assertFalse($container->has(CheckStateListener::class));
        self::assertSame([], $stateCheckers);
    }

    public function testEasyLockTtlMarginSecondsIsApplied(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/easy_lock_ttl_margin.php'],
            bundles: [new EasyLockBundle()]
        )->getContainer();

        $locker = $container->get(LockerInterface::class);

        self::assertInstanceOf(LambdaDeadlineLocker::class, $locker);
        self::assertSame(
            30,
            new ReflectionProperty(LambdaDeadlineLocker::class, 'ttlMarginSeconds')->getValue($locker)
        );
    }

    public function testLockerIsDecoratedWhenEasyLockBundleIsEnabled(): void
    {
        $container = $this->getKernel(
            bundles: [new EasyLockBundle()]
        )->getContainer();

        $locker = $container->get(LockerInterface::class);

        self::assertInstanceOf(LambdaDeadlineLocker::class, $locker);
        self::assertInstanceOf(
            Locker::class,
            new ReflectionProperty(LambdaDeadlineLocker::class, 'decorated')->getValue($locker)
        );
        self::assertSame(
            5,
            new ReflectionProperty(LambdaDeadlineLocker::class, 'ttlMarginSeconds')->getValue($locker)
        );
    }

    public function testResetServicesEnabledByDefault(): void
    {
        $container = $this->getKernel(
            bundles: [new BrefMessengerBundle()]
        )->getContainer();

        self::assertTrue($container->has(ResetServicesListener::class));
    }

    public function testSanity(): void
    {
        $container = $this->getKernel()
            ->getContainer();

        self::assertTrue($container->has(PhpSourceProcessor::class));
        self::assertTrue($container->has(PhpRuntimeInfoListener::class));
        self::assertTrue($container->has(EnvelopeTracer::class));
        self::assertTrue($container->hasParameter(ConfigParam::AssetsSeparateDomainEnabled->value));
        self::assertFalse($container->has(LambdaDeadlineLocker::class));
        self::assertFalse($container->hasParameter(ConfigParam::EasyLockTtlMarginSeconds->value));
    }

    public function testSqsHandlerUsesEnvelopeTracerByDefault(): void
    {
        $container = $this->getKernel(
            bundles: [new BrefMessengerBundle()]
        )->getContainer();
        /** @var \EonX\EasyServerless\Messenger\SqsHandler\SqsHandler $sqsHandler */
        $sqsHandler = $container->get(SqsHandler::class);

        $envelopeTracer = new ReflectionProperty(SqsHandler::class, 'envelopeTracer')->getValue($sqsHandler);

        self::assertInstanceOf(EnvelopeTracer::class, $envelopeTracer);
    }

    public function testStateChecksEnabledByDefault(): void
    {
        $container = $this->getKernel(
            configs: [__DIR__ . '/../../Fixture/config/state_checker.php'],
            bundles: [new BrefMessengerBundle()]
        )->getContainer();

        $stateCheckers = new ReflectionProperty(AbstractSqsHandler::class, 'stateCheckers')
            ->getValue($container->get(SqsHandler::class));

        self::assertTrue($container->has(CheckStateListener::class));
        self::assertEquals([new StateCheckerStub()], $stateCheckers);
    }
}
