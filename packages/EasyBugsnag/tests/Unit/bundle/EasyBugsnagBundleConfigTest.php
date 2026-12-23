<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Bundle;

use Bugsnag\Client;
use EonX\EasyBugsnag\Bundle\EasyBugsnagBundle;
use EonX\EasyBugsnag\Bundle\Enum\ConfigServiceId;
use EonX\EasyBugsnag\Common\Configurator\AppNameClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\AwsEcsFargateClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\BasicsClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\DatabaseErrorScrubberClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\RuntimeVersionClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\SensitiveDataSanitizerClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\SessionTrackingClientConfigurator;
use EonX\EasyBugsnag\Common\Listener\ShutdownStrategyListener;
use EonX\EasyBugsnag\Common\Listener\WorkerMessageReceivedListener;
use EonX\EasyBugsnag\Common\Resolver\AppNameResolverInterface;
use EonX\EasyBugsnag\Common\Subscriber\SessionTrackingMessengerSubscriber;
use EonX\EasyBugsnag\Common\Tracker\SessionTracker;
use EonX\EasyBugsnag\Doctrine\Logger\QueryBreadcrumbLogger;
use EonX\EasyBugsnag\Doctrine\Middleware\BreadcrumbLoggerMiddleware;
use EonX\EasyServerless\Bundle\EasyServerlessBundle;
use EonX\EasyServerless\Messenger\Event\EnvelopeDispatchedEvent;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Messenger\Event\WorkerRunningEvent;

final class EasyBugsnagBundleConfigTest extends TestCase
{
    public function testCustomConfigIsPassedToServices(): void
    {
        $container = $this->loadConfig([
            'api_key' => 'some-api-key',
            'app_name' => [
                'env_var' => 'SOME_APP_NAME',
            ],
            'aws_ecs_fargate' => [
                'meta_storage_filename' => '/some-storage-filename',
                'meta_url' => 'https://example.com/some-meta-url',
            ],
            'project_root' => '/some-project-root',
            'release_stage' => 'some-stage',
            'runtime' => 'some-runtime',
            'runtime_version' => '1.2.3',
            'session_tracking' => [
                'cache_directory' => '/some-cache-directory',
                'cache_expires_after' => 60,
                'cache_namespace' => 'some-namespace',
                'exclude_urls' => ['/some-url', '/another-url'],
                'exclude_urls_delimiter' => '~',
            ],
            'strip_path' => '/some-strip-path',
        ]);

        self::assertSame(['some-api-key'], $this->getArguments($container, Client::class));
        self::assertSame([
            '$appNameEnvVar' => 'SOME_APP_NAME',
        ], $this->getArguments($container, AppNameResolverInterface::class));
        self::assertSame([
            '$storageFilename' => '/some-storage-filename',
            '$url' => 'https://example.com/some-meta-url',
        ], $this->getArguments($container, AwsEcsFargateClientConfigurator::class));
        self::assertSame([
            '$projectRoot' => '/some-project-root',
            '$stripPath' => '/some-strip-path',
            '$releaseStage' => 'some-stage',
        ], $this->getArguments($container, BasicsClientConfigurator::class));
        self::assertSame([
            '$runtime' => 'some-runtime',
            '$version' => '1.2.3',
        ], $this->getArguments($container, RuntimeVersionClientConfigurator::class));
        self::assertSame([
            '$namespace' => 'some-namespace',
            '$directory' => '/some-cache-directory',
        ], $this->getArguments($container, ConfigServiceId::SessionTrackingCache->value));
        self::assertSame([
            '$exclude' => ['/some-url', '/another-url'],
            '$excludeDelimiter' => '~',
        ], $this->getArguments($container, SessionTracker::class));
        self::assertSame(
            60,
            $this->getArguments($container, SessionTrackingClientConfigurator::class)['$expiresAfter']
        );
    }

    public function testDefaultConfig(): void
    {
        $container = $this->loadConfig([
            'api_key' => 'some-api-key',
        ]);

        self::assertSame([
            'easy_bugsnag.api_key' => 'some-api-key',
            'easy_bugsnag.project_root' => '%kernel.project_dir%/src',
            'easy_bugsnag.release_stage' => '%env(APP_ENV)%',
            'easy_bugsnag.runtime' => 'symfony',
            'easy_bugsnag.runtime_version' => Kernel::VERSION,
            'easy_bugsnag.strip_path' => '%kernel.project_dir%',
        ], $this->getPackageParameters($container));
        self::assertTrue($container->has(BasicsClientConfigurator::class));
        self::assertTrue($container->has(DatabaseErrorScrubberClientConfigurator::class));
        self::assertTrue($container->has(RuntimeVersionClientConfigurator::class));
        self::assertTrue($container->has(SensitiveDataSanitizerClientConfigurator::class));
        self::assertFalse($container->has(AppNameClientConfigurator::class));
        self::assertFalse($container->has(AwsEcsFargateClientConfigurator::class));
        self::assertFalse($container->has(QueryBreadcrumbLogger::class));
        self::assertFalse($container->has(SessionTracker::class));
        self::assertFalse($container->has(WorkerMessageReceivedListener::class));
    }

    public function testDefaultConfigOfEnabledFeatures(): void
    {
        $container = $this->loadConfig([
            'api_key' => 'some-api-key',
            'app_name' => true,
            'aws_ecs_fargate' => true,
            'doctrine_dbal' => true,
            'session_tracking' => true,
        ]);

        $parameters = $this->getPackageParameters($container);
        self::assertSame('APP_NAME', $parameters['easy_bugsnag.app_name_env_var']);
        self::assertSame(
            '%kernel.cache_dir%/aws_ecs_fargate_meta.json',
            $parameters['easy_bugsnag.aws_ecs_fargate_meta_storage_filename']
        );
        self::assertNull($parameters['easy_bugsnag.aws_ecs_fargate_meta_url']);
        self::assertFalse($parameters['easy_bugsnag.doctrine_dbal.log_query_values']);
        self::assertSame('%kernel.cache_dir%', $parameters['easy_bugsnag.session_tracking_cache_directory']);
        self::assertSame(3600, $parameters['easy_bugsnag.session_tracking_cache_expires_after']);
        self::assertSame('easy_bugsnag_sessions', $parameters['easy_bugsnag.session_tracking_cache_namespace']);
        self::assertSame([], $parameters['easy_bugsnag.session_tracking_exclude_urls']);
        self::assertSame('#', $parameters['easy_bugsnag.session_tracking_exclude_urls_delimiter']);
        self::assertSame([['connection' => 'default']], $this->getMiddlewareTags($container));
        self::assertFalse($container->has(SessionTrackingMessengerSubscriber::class));
    }

    public function testDoctrineDbalConnections(): void
    {
        $container = $this->loadConfig([
            'api_key' => 'some-api-key',
            'doctrine_dbal' => [
                'connections' => ['first', 'second'],
            ],
        ]);

        self::assertSame(
            [['connection' => 'first'], ['connection' => 'second']],
            $this->getMiddlewareTags($container)
        );
    }

    public function testMissingApiKey(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('The child config "api_key" under "easy_bugsnag" must be configured');

        $this->loadConfig([]);
    }

    public function testShutdownStrategyListenerEventsWithEasyServerlessBundle(): void
    {
        $container = $this->loadConfig(
            [
                'api_key' => 'some-api-key',
            ],
            [
                'EasyServerlessBundle' => EasyServerlessBundle::class,
            ]
        );

        $tags = $container->getDefinition(ShutdownStrategyListener::class)
            ->getTag('kernel.event_listener');
        self::assertSame([
            TerminateEvent::class,
            ConsoleTerminateEvent::class,
            WorkerRunningEvent::class,
            EnvelopeDispatchedEvent::class,
        ], \array_column($tags, 'event'));
    }

    private function getArguments(ContainerBuilder $container, string $id): array
    {
        /** @var array $arguments */
        $arguments = $container->getParameterBag()
            ->resolveValue($container->getDefinition($id)->getArguments());

        return $arguments;
    }

    private function getMiddlewareTags(ContainerBuilder $container): array
    {
        $tags = [];

        foreach ($container->getDefinitions() as $definition) {
            if ($definition->getClass() === BreadcrumbLoggerMiddleware::class) {
                $tags = [...$tags, ...$definition->getTag('doctrine.middleware')];
            }
        }

        return $tags;
    }

    private function getPackageParameters(ContainerBuilder $container): array
    {
        $parameters = \array_filter(
            $container->getParameterBag()
                ->all(),
            static fn(string $name): bool => \str_starts_with($name, 'easy_bugsnag.'),
            \ARRAY_FILTER_USE_KEY
        );
        \ksort($parameters);

        return $parameters;
    }

    /**
     * @param array<string, string>|null $bundles
     */
    private function loadConfig(array $config, ?array $bundles = null): ContainerBuilder
    {
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.build_dir' => \sys_get_temp_dir(),
            'kernel.bundles' => $bundles ?? [],
            'kernel.environment' => 'test',
        ]));

        new EasyBugsnagBundle()
            ->getContainerExtension()
            ?->load([$config], $container);

        return $container;
    }
}
