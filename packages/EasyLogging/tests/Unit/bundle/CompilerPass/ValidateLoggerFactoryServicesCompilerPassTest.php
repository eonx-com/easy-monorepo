<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Bundle\CompilerPass;

use EonX\EasyLogging\Configurator\LoggerConfiguratorInterface;
use EonX\EasyLogging\Provider\HandlerConfigProviderInterface;
use EonX\EasyLogging\Tests\Stub\Kernel\KernelStub;
use EonX\EasyLogging\Tests\Stub\Processor\SelfConfigProvidingProcessorStub;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DependencyInjection\Exception\LogicException;

final class ValidateLoggerFactoryServicesCompilerPassTest extends AbstractUnitTestCase
{
    private const string FIXTURE_DIR = __DIR__ . '/../../../Fixture/config/';

    /**
     * @see testItThrowsExceptionForUnsupportedService
     */
    public static function provideItThrowsExceptionForUnsupportedServiceData(): iterable
    {
        yield 'Logger configurator' => [
            'fixture' => 'legacy_logger_configurator.php',
            'expectedMessage' => 'Service "some-logger-configurator" implements "'
                . LoggerConfiguratorInterface::class . '", which is used by the Laravel '
                . 'integration only and is ignored in Symfony: configure the logger through symfony/monolog-bundle.',
        ];
        yield 'After ignored services' => [
            'fixture' => 'legacy_handler_config_provider_after_ignored_services.php',
            'expectedMessage' => 'Service "some-handler-config-provider" implements "'
                . HandlerConfigProviderInterface::class . '"',
        ];
        yield 'Class from a parameter' => [
            'fixture' => 'legacy_handler_config_provider_parameter_class.php',
            'expectedMessage' => 'Service "some-handler-config-provider" implements "'
                . HandlerConfigProviderInterface::class . '", which is used by the Laravel '
                . 'integration only and is ignored in Symfony: declare the handler under "monolog.handlers".',
        ];
    }

    public function testItAllowsProcessorConfigProviderWithMonologProcessorTag(): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . 'legacy_processor_config_provider_tagged.php'],
            environment: 'test_legacy_processor_tagged'
        );

        $kernel->boot();

        /** @var \Monolog\Logger $logger */
        $logger = $kernel->getContainer()
            ->get('logger');
        self::assertContains(
            $kernel->getContainer()
                ->get(SelfConfigProvidingProcessorStub::class),
            $logger->getProcessors()
        );
    }

    public function testItIgnoresAbstractAndSyntheticServices(): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . 'legacy_abstract_and_synthetic_services.php'],
            environment: 'test_legacy_abstract_and_synthetic'
        );

        $this->expectNotToPerformAssertions();

        $kernel->boot();
    }

    #[DataProvider('provideItThrowsExceptionForUnsupportedServiceData')]
    public function testItThrowsExceptionForUnsupportedService(string $fixture, string $expectedMessage): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . $fixture],
            environment: 'test_unsupported_' . \md5($fixture)
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($expectedMessage);

        $kernel->boot();
    }
}
