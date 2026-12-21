<?php
declare(strict_types=1);

namespace EonX\EasyLogging\Tests\Unit\Bundle;

use Bugsnag\Client;
use DateTimeImmutable;
use EonX\EasyLogging\Bundle\EasyLoggingBundle;
use EonX\EasyLogging\Bundle\Enum\ConfigServiceId;
use EonX\EasyLogging\Factory\LoggerFactoryInterface;
use EonX\EasyLogging\Formatter\JsonFormatter;
use EonX\EasyLogging\MonologHandler\BugsnagMonologHandler;
use EonX\EasyLogging\Processor\SensitiveDataSanitizerProcessor;
use EonX\EasyLogging\Provider\HandlerConfigProviderInterface;
use EonX\EasyLogging\Provider\ProcessorConfigProviderInterface;
use EonX\EasyLogging\Tests\Stub\Factory\BugsnagClientFactoryStub;
use EonX\EasyLogging\Tests\Stub\Kernel\KernelStub;
use EonX\EasyLogging\Tests\Stub\Processor\SelfConfigProvidingProcessorStub;
use EonX\EasyLogging\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyUtils\Bundle\EasyUtilsBundle;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\FingersCrossedHandler;
use Monolog\Handler\NullHandler;
use Monolog\Handler\TestHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\MonologBundle\MonologBundle;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\LogicException;

final class EasyLoggingBundleTest extends AbstractUnitTestCase
{
    private const string FIXTURE_DIR = __DIR__ . '/../../Fixture/config/';

    protected function tearDown(): void
    {
        BugsnagClientFactoryStub::reset();

        parent::tearDown();
    }

    /**
     * The Bugsnag client needs a logger through its configurators, and the loggers need the client through the Bugsnag
     * handler: whatever service is built first, the container must build one client only, otherwise the shutdown
     * strategy flushes a client that is not the one the handler reports to.
     *
     * @see testBugsnagClientIsBuiltOnceWhenItDependsOnLogger
     */
    public static function provideBugsnagClientIsBuiltOnceWhenItDependsOnLoggerData(): iterable
    {
        yield 'Bugsnag client built first' => [
            'firstServiceId' => Client::class,
            'fixtures' => [],
        ];
        yield 'Logger of the "app" channel built first' => [
            'firstServiceId' => 'logger',
            'fixtures' => [],
        ];
        yield 'Logger of the "other" channel built first' => [
            'firstServiceId' => 'monolog.logger.other',
            'fixtures' => [],
        ];
        yield 'Bugsnag client built first, handler declared by the application with autowiring' => [
            'firstServiceId' => Client::class,
            'fixtures' => ['bugsnag_handler_formatter.php'],
        ];
        yield 'Logger built first, handler declared by the application with autowiring' => [
            'firstServiceId' => 'logger',
            'fixtures' => ['bugsnag_handler_formatter.php'],
        ];
    }

    /**
     * @see testItSucceedsWithApplicationBugsnagClient
     */
    public static function provideBugsnagClientOverrides(): iterable
    {
        yield 'Named alias' => ['bugsnag_client_alias.php'];
        yield 'Default binding' => ['bugsnag_client_binding.php'];
    }

    /**
     * @see testBugsnagHandlerFollowsProcessedConfig
     */
    public static function provideBugsnagHandlerFollowsProcessedConfigData(): iterable
    {
        yield 'Not configured' => [
            'fixtures' => [],
            'expectedChannel' => null,
        ];
        yield 'Boolean shorthand false' => [
            'fixtures' => ['bugsnag_handler_disabled_shorthand.php'],
            'expectedChannel' => null,
        ];
        yield 'Boolean shorthand true' => [
            'fixtures' => ['bugsnag_handler.php'],
            'expectedChannel' => 'app',
        ];
        yield 'Enabled false' => [
            'fixtures' => ['bugsnag_handler_disabled.php'],
            'expectedChannel' => null,
        ];
        yield 'Enabled true' => [
            'fixtures' => ['bugsnag_handler_enabled.php'],
            'expectedChannel' => 'app',
        ];
        yield 'Level only enables the handler' => [
            'fixtures' => ['bugsnag_handler_level.php'],
            'expectedChannel' => 'app',
        ];
        yield 'Channels only enable the handler' => [
            'fixtures' => ['bugsnag_handler_channels.php'],
            'expectedChannel' => 'other',
        ];
        yield 'Enabled false in a later config wins' => [
            'fixtures' => ['bugsnag_handler.php', 'bugsnag_handler_disabled.php'],
            'expectedChannel' => null,
        ];
        yield 'Hyphenated key' => [
            'fixtures' => ['bugsnag_handler_hyphenated_key.php'],
            'expectedChannel' => 'other',
        ];
        yield 'Exclusive channels' => [
            'fixtures' => ['bugsnag_handler_exclusive_channels.php'],
            'expectedChannel' => 'app',
        ];
        yield 'Later config without "enabled" re-enables the handler' => [
            'fixtures' => ['bugsnag_handler_disabled.php', 'bugsnag_handler_channels.php'],
            'expectedChannel' => 'other',
        ];
    }

    /**
     * @see testBugsnagHandlerOfApplicationUnderDefaultNameKeepsItsChannels
     */
    public static function provideBugsnagHandlerOfApplicationUnderDefaultNameKeepsItsChannelsData(): iterable
    {
        yield 'Bugsnag handler enabled, inclusive channels' => [
            'bundleFixture' => 'bugsnag_handler.php',
            'applicationFixture' => 'bugsnag_handler_declared_by_app_default_name_channels.php',
            'expectedChannels' => ['other'],
        ];
        yield 'Bugsnag handler enabled, exclusive channels' => [
            'bundleFixture' => 'bugsnag_handler.php',
            'applicationFixture' => 'bugsnag_handler_declared_by_app_default_name_exclusive_channels.php',
            'expectedChannels' => ['app'],
        ];
        yield 'Bugsnag handler disabled, inclusive channels' => [
            'bundleFixture' => 'bugsnag_handler_disabled.php',
            'applicationFixture' => 'bugsnag_handler_declared_by_app_default_name_channels.php',
            'expectedChannels' => ['other'],
        ];
    }

    /**
     * @see testBugsnagHandlerOverriddenByApplicationKeepsChannels
     */
    public static function provideBugsnagHandlerOverriddenByApplicationKeepsChannelsData(): iterable
    {
        $fixtures = ['bugsnag_handler_overridden_by_null_handler.php', 'bugsnag_handler_overridden_by_service_id.php'];

        foreach ($fixtures as $fixture) {
            yield 'Bugsnag handler enabled, ' . $fixture => [
                'fixtures' => ['bugsnag_handler_channels.php', $fixture],
                'expectedChannels' => ['other'],
            ];
            yield 'Bugsnag handler disabled, ' . $fixture => [
                'fixtures' => [$fixture],
                'expectedChannels' => ['app', 'other'],
            ];
        }
    }

    /**
     * @see testBugsnagHandlerOverriddenByOtherHandlerTypeCompiles
     */
    public static function provideBugsnagHandlerOverriddenByOtherHandlerTypeCompilesData(): iterable
    {
        yield 'Bugsnag handler enabled' => [
            'bundleFixture' => 'bugsnag_handler.php',
        ];
        yield 'Bugsnag handler disabled' => [
            'bundleFixture' => 'bugsnag_handler_disabled.php',
        ];
    }

    /**
     * @see testBugsnagHandlerTargetedByApplicationHandlerIsAttachedOnce
     */
    public static function provideBugsnagHandlerTargetedByApplicationHandlerIsAttachedOnceData(): iterable
    {
        yield 'Monolog handler id' => [
            'fixture' => 'bugsnag_handler_targeted_by_app_handler.php',
        ];
        yield 'Bundle service id' => [
            'fixture' => 'bugsnag_handler_targeted_by_app_handler_bundle_service_id.php',
        ];
    }

    /**
     * @see testThrowsOnLegacyLoggerFactoryService
     */
    public static function provideThrowsOnLegacyLoggerFactoryServiceData(): iterable
    {
        yield 'Handler config provider' => [
            'fixture' => 'legacy_handler_config_provider.php',
            'interface' => HandlerConfigProviderInterface::class,
        ];
        yield 'Processor config provider neither autoconfigured nor tagged monolog.processor' => [
            'fixture' => 'legacy_processor_config_provider.php',
            'interface' => ProcessorConfigProviderInterface::class,
        ];
    }

    /**
     * @param string[] $fixtures
     */
    #[DataProvider('provideBugsnagClientIsBuiltOnceWhenItDependsOnLoggerData')]
    public function testBugsnagClientIsBuiltOnceWhenItDependsOnLogger(string $firstServiceId, array $fixtures): void
    {
        // The handler is attached to both the "app" channel (the logger the configurator gets) and the "other" channel
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_channels.php',
                self::FIXTURE_DIR . 'bugsnag_handler_more_channels.php',
                self::FIXTURE_DIR . 'bugsnag_client_depending_on_logger.php',
                ...\array_map(static fn(string $fixture): string => self::FIXTURE_DIR . $fixture, $fixtures),
            ],
            'test_bugsnag_client_depending_on_logger_' . \md5(\implode(',', $fixtures))
        );

        $container->get($firstServiceId);
        $expectedClientsCount = $firstServiceId === Client::class ? 1 : 0;
        self::assertSame($expectedClientsCount, BugsnagClientFactoryStub::getCreatedClientsCount());

        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $container->get($firstServiceId === Client::class ? 'logger' : $firstServiceId);
        $logger->info('Below the handler level');
        self::assertSame($expectedClientsCount, BugsnagClientFactoryStub::getCreatedClientsCount());
        $logger->warning('Already reported', ['exception_reported_by_error_handler' => true]);
        self::assertSame($expectedClientsCount, BugsnagClientFactoryStub::getCreatedClientsCount());

        $logger->warning('First warning');
        self::assertSame(1, BugsnagClientFactoryStub::getCreatedClientsCount());
        $logger->warning('Second warning');
        self::assertSame(1, BugsnagClientFactoryStub::getCreatedClientsCount());

        /** @var \Bugsnag\Client $client */
        $client = $container->get(Client::class);
        $reports = $this->getReports($client);
        self::assertCount(2, $reports);
        self::assertSame('First warning', $reports[0]->getName());
        self::assertSame('Second warning', $reports[1]->getName());
        self::assertSame($logger::class, $reports[0]->getMetaData()['logger']['class'] ?? null);
    }

    public function testBugsnagHandlerChannelsAreMergedAcrossConfigs(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_channels.php',
                self::FIXTURE_DIR . 'bugsnag_handler_more_channels.php',
            ],
            'test_bugsnag_more_channels'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertTrue(
            $this->hasInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class),
            'The channels of the first config file must be kept when another config file adds channels.'
        );
        self::assertTrue(
            $this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class),
            'The channels of the following config files must be merged with the ones of the first config file.'
        );
    }

    public function testBugsnagHandlerChannelsAreMergedWithMonologHandlerChannels(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_monolog_channels.php',
            ],
            'test_bugsnag_monolog_channels'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertSame(1, $this->countInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class));
        self::assertSame(1, $this->countInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class));
    }

    /**
     * @param string[] $fixtures
     */
    #[DataProvider('provideBugsnagHandlerFollowsProcessedConfigData')]
    public function testBugsnagHandlerFollowsProcessedConfig(array $fixtures, ?string $expectedChannel): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                ...\array_map(static fn(string $fixture): string => self::FIXTURE_DIR . $fixture, $fixtures),
            ],
            'test_bugsnag_matrix_' . \md5(\implode(',', $fixtures))
        );

        self::assertSame($expectedChannel !== null, $container->has(BugsnagMonologHandler::class));

        foreach (['app', 'other'] as $channel) {
            /** @var \Monolog\Logger $logger */
            $logger = $container->get($channel === 'app' ? 'logger' : 'monolog.logger.' . $channel);

            self::assertSame(
                $channel === $expectedChannel,
                $this->hasInstanceOf($logger->getHandlers(), BugsnagMonologHandler::class),
                \sprintf('Unexpected Bugsnag handler presence on the "%s" channel.', $channel)
            );
        }
    }

    public function testBugsnagHandlerFormatterCanBeOverriddenByApplication(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_formatter.php',
            ],
            'test_bugsnag_formatter'
        );

        $bugsnagHandler = $this->findBugsnagHandler($container);

        self::assertInstanceOf(LineFormatter::class, $bugsnagHandler->getFormatter());
        self::assertSame(
            'Some message',
            $bugsnagHandler->getFormatter()
                ->format(new LogRecord(new DateTimeImmutable(), 'app', Level::Error, 'Some message')),
            'The application definition of the handler (with its formatter) must win over the bundle one.'
        );
    }

    public function testBugsnagHandlerIsAttachedOncePerChannel(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler_channels.php',
                self::FIXTURE_DIR . 'bugsnag_handler_app_and_other_channels.php',
            ],
            'test_bugsnag_overlapping_channels'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertSame(1, $this->countInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class));
        self::assertSame(1, $this->countInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class));
    }

    public function testBugsnagHandlerIsNotRegisteredWhenDeclaredByApplication(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_declared_by_app.php',
            ],
            'test_bugsnag_declared_by_app'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertFalse(
            $this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class),
            'The bundle must not attach the handler when the application declares it itself.'
        );
        self::assertSame(
            1,
            $this->countInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class),
            'The handler declared by the application must be attached exactly once.'
        );
    }

    public function testBugsnagHandlerIsNotRegisteredWhenDeclaredByApplicationUnderCustomServiceId(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_declared_by_app_custom_id.php',
            ],
            'test_bugsnag_declared_by_app_custom_id'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertFalse(
            $this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class),
            'The bundle must not attach the handler when the application declares it under its own service id.'
        );
        self::assertSame(
            1,
            $this->countInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class),
            'The handler declared by the application must be attached exactly once.'
        );
    }

    public function testBugsnagHandlerIsNotRegisteredWhenDeclaredByApplicationUnderParameterServiceId(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_declared_by_app_parameter_id.php',
            ],
            'test_bugsnag_declared_by_app_parameter_id'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertFalse(
            $this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class),
            'The bundle must resolve container parameters in the service id declared by the application.'
        );
        self::assertSame(
            1,
            $this->countInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class),
            'The handler declared by the application must be attached exactly once.'
        );
    }

    #[RequiresMethod(ContainerBuilder::class, 'setExtensionConfig')]
    public function testBugsnagHandlerIsNotRegisteredWhenEnabledEnvIsFalse(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler_enabled_env_false.php',
            ],
            'test_bugsnag_enabled_env_false'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');

        self::assertFalse($container->has(BugsnagMonologHandler::class));
        self::assertFalse($this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class));
    }

    public function testBugsnagHandlerIsRegisteredForConfiguredChannelsOnly(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_channels.php',
            ],
            'test_bugsnag_channels'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertTrue(
            $this->hasInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class),
            'The Bugsnag handler must be attached to the configured "other" channel.'
        );
        self::assertFalse(
            $this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class),
            'The Bugsnag handler must not be attached to channels outside "bugsnag_handler.channels".'
        );
    }

    public function testBugsnagHandlerIsRegisteredForMainChannelByDefault(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
            ],
            'test_bugsnag'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertTrue(
            $this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class),
            'The Bugsnag handler must be attached to the main "app" channel when "bugsnag_handler.channels" is empty.'
        );
        self::assertFalse(
            $this->hasInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class),
            'The Bugsnag handler must not be attached to other channels when "bugsnag_handler.channels" is empty.'
        );
    }

    public function testBugsnagHandlerIsWrappedWhenNestedByApplication(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_nested.php',
            ],
            'test_bugsnag_nested'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');

        self::assertTrue($this->hasInstanceOf($appLogger->getHandlers(), FingersCrossedHandler::class));
        self::assertFalse($this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class));
    }

    public function testBugsnagHandlerKeepsItsPositionAmongMonologHandlers(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'monolog_handler_with_priority.php',
            ],
            'test_bugsnag_position'
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');

        self::assertSame(
            [TestHandler::class, BugsnagMonologHandler::class, TestHandler::class],
            \array_map(static fn(object $handler): string => $handler::class, $appLogger->getHandlers())
        );
    }

    /**
     * @param string[] $expectedChannels
     */
    #[DataProvider('provideBugsnagHandlerOfApplicationUnderDefaultNameKeepsItsChannelsData')]
    public function testBugsnagHandlerOfApplicationUnderDefaultNameKeepsItsChannels(
        string $bundleFixture,
        string $applicationFixture,
        array $expectedChannels,
    ): void {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . $bundleFixture,
                self::FIXTURE_DIR . $applicationFixture,
            ],
            'test_bugsnag_default_name_' . \md5($bundleFixture . $applicationFixture)
        );

        foreach (['app', 'other'] as $channel) {
            /** @var \Monolog\Logger $logger */
            $logger = $container->get($channel === 'app' ? 'logger' : 'monolog.logger.' . $channel);

            self::assertSame(
                \in_array($channel, $expectedChannels, true) ? 1 : 0,
                $this->countInstanceOf($logger->getHandlers(), BugsnagMonologHandler::class),
                \sprintf('Unexpected Bugsnag handler count on the "%s" channel.', $channel)
            );
        }
    }

    /**
     * @param string[] $fixtures
     * @param string[] $expectedChannels
     */
    #[DataProvider('provideBugsnagHandlerOverriddenByApplicationKeepsChannelsData')]
    public function testBugsnagHandlerOverriddenByApplicationKeepsChannels(
        array $fixtures,
        array $expectedChannels,
    ): void {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                ...\array_map(static fn(string $fixture): string => self::FIXTURE_DIR . $fixture, $fixtures),
            ],
            'test_bugsnag_overridden_' . \md5(\implode(',', $fixtures))
        );

        foreach (['app', 'other'] as $channel) {
            /** @var \Monolog\Logger $logger */
            $logger = $container->get($channel === 'app' ? 'logger' : 'monolog.logger.' . $channel);

            self::assertSame(
                \in_array($channel, $expectedChannels, true),
                $this->hasInstanceOf($logger->getHandlers(), NullHandler::class),
                \sprintf('Unexpected null handler presence on the "%s" channel.', $channel)
            );
        }
    }

    #[DataProvider('provideBugsnagHandlerOverriddenByOtherHandlerTypeCompilesData')]
    public function testBugsnagHandlerOverriddenByOtherHandlerTypeCompiles(string $bundleFixture): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . $bundleFixture,
                self::FIXTURE_DIR . 'bugsnag_handler_overridden_by_rollbar_handler.php',
            ],
            'test_bugsnag_overridden_by_rollbar_' . \md5($bundleFixture)
        );

        self::assertTrue($container->has('logger'));
    }

    #[DataProvider('provideBugsnagHandlerTargetedByApplicationHandlerIsAttachedOnceData')]
    public function testBugsnagHandlerTargetedByApplicationHandlerIsAttachedOnce(string $fixture): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . $fixture,
            ],
            'test_bugsnag_targeted_' . \md5($fixture)
        );

        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');
        /** @var \Monolog\Logger $otherLogger */
        $otherLogger = $container->get('monolog.logger.other');

        self::assertFalse($this->hasInstanceOf($appLogger->getHandlers(), BugsnagMonologHandler::class));
        self::assertSame(1, $this->countInstanceOf($otherLogger->getHandlers(), BugsnagMonologHandler::class));
    }

    public function testBugsnagHandlerUsesConfiguredLevel(): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler_level.php',
            ],
            'test_bugsnag_level'
        );

        self::assertSame(
            Level::Error,
            $this->findBugsnagHandler($container)
                ->getLevel(),
            'The "bugsnag_handler.level" option must apply to the handler attached through symfony/monolog-bundle.'
        );
    }

    public function testDefaultConfigLeavesLoggerToMonologBundle(): void
    {
        $container = $this->bootKernel([], 'test_default');

        self::assertInstanceOf(Logger::class, $container->get(LoggerInterface::class));
        self::assertInstanceOf(JsonFormatter::class, $container->get(ConfigServiceId::JsonFormatter->value));
        self::assertFalse(
            $container->has(LoggerFactoryInterface::class),
            'The LoggerFactory is a Laravel-only mechanism and must not be registered in Symfony.'
        );
        self::assertFalse($container->has(BugsnagMonologHandler::class));
    }

    #[DataProvider('provideBugsnagClientOverrides')]
    public function testItSucceedsWithApplicationBugsnagClient(string $fixture): void
    {
        $container = $this->bootKernel(
            [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_client_depending_on_logger.php',
                self::FIXTURE_DIR . $fixture,
            ],
            'test_bugsnag_client_override_' . \md5($fixture)
        );

        /** @var \Psr\Log\LoggerInterface $logger */
        $logger = $container->get('logger');
        $logger->warning('Some message');

        /** @var \Bugsnag\Client $client */
        $client = $container->get('app.bugsnag_client');
        self::assertCount(1, $this->getReports($client));
        self::assertFalse($container->initialized(Client::class));
    }

    public function testLegacyProcessorConfigProviderIsAllowedWhenAutoconfigured(): void
    {
        /** @var \Monolog\Logger $logger */
        $logger = $this->bootKernel(
            [self::FIXTURE_DIR . 'legacy_processor_config_provider_autoconfigured.php'],
            'test_legacy_processor_autoconfigured'
        )->get('logger');

        self::assertTrue($this->hasInstanceOf($logger->getProcessors(), SelfConfigProvidingProcessorStub::class));
    }

    public function testMonologBundleOwnsLoggerService(): void
    {
        $logger = $this->bootKernel([self::FIXTURE_DIR . 'monolog_test_handler.php'], 'test_monolog_test_handler')
            ->get('logger');

        // Recognisable by the TestHandler declared in the fixture
        self::assertInstanceOf(Logger::class, $logger);
        self::assertTrue(
            $this->hasInstanceOf($logger->getHandlers(), TestHandler::class),
            'The "logger" service must be provided by symfony/monolog-bundle.'
        );
    }

    public function testSensitiveDataSanitizerCanBeDisabledWithoutEasyUtils(): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . 'sensitive_data_sanitizer_disabled.php'],
            bundles: [new MonologBundle(), new EasyLoggingBundle()],
            environment: 'test_sanitizer_disabled'
        );
        $kernel->boot();

        self::assertFalse($kernel->getContainer()->has(SensitiveDataSanitizerProcessor::class));
    }

    public function testSensitiveDataSanitizerIsEnabledByDefault(): void
    {
        /** @var \Monolog\Logger $logger */
        $logger = $this->bootKernel([], 'test_default')
            ->get('logger');

        self::assertTrue(
            $this->hasInstanceOf($logger->getProcessors(), SensitiveDataSanitizerProcessor::class),
            'The SensitiveDataSanitizerProcessor must be enabled by default.'
        );
    }

    #[DataProvider('provideThrowsOnLegacyLoggerFactoryServiceData')]
    public function testThrowsOnLegacyLoggerFactoryService(string $fixture, string $interface): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . $fixture],
            environment: 'test_legacy_' . \md5($fixture)
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage($interface);

        $kernel->boot();
    }

    public function testThrowsOnMixedBugsnagHandlerAndMonologHandlerChannels(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler.php',
                self::FIXTURE_DIR . 'bugsnag_handler_monolog_exclusive_channels.php',
            ],
            environment: 'test_bugsnag_monolog_exclusive_channels'
        );

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"monolog.handlers.easy_logging_bugsnag.channels"');

        $kernel->boot();
    }

    public function testThrowsOnMixedBugsnagHandlerChannels(): void
    {
        $kernel = new KernelStub(
            configs: [
                self::FIXTURE_DIR . 'bugsnag_client.php',
                self::FIXTURE_DIR . 'bugsnag_handler_mixed_channels.php',
            ],
            environment: 'test_bugsnag_mixed_channels'
        );

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Cannot combine exclusive/inclusive definitions in channels list.');

        $kernel->boot();
    }

    public function testThrowsWhenMonologBundleIsNotRegistered(): void
    {
        $kernel = new KernelStub(
            configs: [self::FIXTURE_DIR . 'without_monolog_bundle.php'],
            bundles: [new EasyUtilsBundle(), new EasyLoggingBundle()],
            environment: 'test_monolog_missing'
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('symfony/monolog-bundle');

        $kernel->boot();
    }

    public function testThrowsWhenSensitiveDataSanitizerIsNotAvailable(): void
    {
        // Enabled by default: no config needed to require EasyUtils
        $kernel = new KernelStub(
            bundles: [new MonologBundle(), new EasyLoggingBundle()],
            environment: 'test_sanitizer_missing'
        );

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('eonx-com/easy-utils');

        $kernel->boot();
    }

    /**
     * @param string[] $configs
     */
    private function bootKernel(array $configs, string $environment): ContainerInterface
    {
        $kernel = new KernelStub(configs: $configs, environment: $environment);
        $kernel->boot();

        return $kernel->getContainer();
    }

    /**
     * @param iterable<object|callable> $items
     * @param class-string $class
     */
    private function countInstanceOf(iterable $items, string $class): int
    {
        $count = 0;

        foreach ($items as $item) {
            if ($item instanceof $class) {
                $count++;
            }
        }

        return $count;
    }

    private function findBugsnagHandler(ContainerInterface $container): BugsnagMonologHandler
    {
        /** @var \Monolog\Logger $appLogger */
        $appLogger = $container->get('logger');

        foreach ($appLogger->getHandlers() as $handler) {
            if ($handler instanceof BugsnagMonologHandler) {
                return $handler;
            }
        }

        self::fail('The Bugsnag handler is not attached to the "app" channel.');
    }

    /**
     * @return \Bugsnag\Report[]
     */
    private function getReports(Client $client): array
    {
        /** @var object $clientHttp */
        $clientHttp = self::getPrivatePropertyValue($client, 'http');
        /** @var \Bugsnag\Report[] $reports */
        $reports = self::getPrivatePropertyValue($clientHttp, 'queue');

        return $reports;
    }

    /**
     * @param iterable<object|callable> $items
     * @param class-string $class
     */
    private function hasInstanceOf(iterable $items, string $class): bool
    {
        return $this->countInstanceOf($items, $class) > 0;
    }
}
