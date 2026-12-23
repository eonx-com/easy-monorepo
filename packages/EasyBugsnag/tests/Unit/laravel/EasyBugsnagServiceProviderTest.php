<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Laravel;

use Bugsnag\Client;
use EonX\EasyBugsnag\Bundle\Enum\ConfigTag;
use EonX\EasyBugsnag\Common\Configurator\AppNameClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\AwsEcsFargateClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\BasicsClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\RuntimeVersionClientConfigurator;
use EonX\EasyBugsnag\Common\Configurator\SensitiveDataSanitizerClientConfigurator;
use EonX\EasyBugsnag\Common\Tracker\SessionTracker;
use EonX\EasyBugsnag\Laravel\EasyBugsnagServiceProvider;
use EonX\EasyBugsnag\Tests\Fixture\Factory\LaravelApplicationFactory;
use EonX\EasyBugsnag\Tests\Stub\Configurator\MetaDataClientConfiguratorStub;
use EonX\EasyUtils\Laravel\EasyUtilsServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\ServiceProvider;
use LogicException;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;

final class EasyBugsnagServiceProviderTest extends AbstractLaravelTestCase
{
    #[WithEnvironmentVariable('SOME_APP_NAME', 'some-app')]
    public function testAppName(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.app_name' => [
                'enabled' => true,
                'env_var' => 'SOME_APP_NAME',
            ],
        ]);

        $report = $this->notify($app);

        self::assertSame([
            'name' => 'some-app',
        ], $report['metaData']['app']);
    }

    #[WithEnvironmentVariable('APP_VERSION')]
    public function testAwsEcsFargate(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.aws_ecs_fargate' => [
                'enabled' => true,
                'meta_storage_filename' => LaravelApplicationFactory::BASE_PATH . '/meta.json',
                'meta_url' => 'file://' . __DIR__ . '/../../Fixture/fargate/task',
            ],
        ]);

        $report = $this->notify($app);

        self::assertSame('some-task-arn', $report['metaData']['aws']['TaskArn']);
        self::assertFileExists(LaravelApplicationFactory::BASE_PATH . '/meta.json');
        self::assertSame('1.2.3', $report['app']['version']);
    }

    public function testConfigIsPublished(): void
    {
        $app = $this->getApp();

        $paths = ServiceProvider::pathsToPublish(EasyBugsnagServiceProvider::class);

        self::assertSame([$app->basePath('config/easy-bugsnag.php')], \array_values($paths));
        self::assertFileExists((string) \array_key_first($paths));
    }

    public function testCustomConfigIsPassedToServices(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.api_key' => 'some-api-key',
            'easy-bugsnag.project_root' => '/some-project-root',
            'easy-bugsnag.release_stage' => 'some-stage',
            'easy-bugsnag.strip_path' => '/some-strip-path',
        ]);

        $report = $this->notify($app);

        $config = $app->make(Client::class)->getConfig();
        self::assertSame('some-api-key', $config->getApiKey());
        self::assertSame('some-stage', $report['app']['releaseStage']);
        self::assertSame('SomeClass.php', $config->getStrippedFilePath('/some-strip-path/SomeClass.php'));
        self::assertTrue($config->isInProject('/some-project-root/SomeClass.php'));
        self::assertFalse($config->isInProject($app->basePath('app/SomeClass.php')));
    }

    public function testDefaultConfig(): void
    {
        $app = $this->getApp();

        $report = $this->notify($app);

        $config = $app->make(Client::class)->getConfig();
        self::assertSame('test', $report['app']['releaseStage']);
        self::assertSame($app->version(), $report['device']['runtimeVersions']['laravel']);
        self::assertSame('app/SomeClass.php', $config->getStrippedFilePath($app->basePath('app/SomeClass.php')));
        self::assertTrue($config->isInProject($app->basePath('app/SomeClass.php')));
        self::assertTrue($app->has(SensitiveDataSanitizerClientConfigurator::class));
        self::assertFalse($app->has(AppNameClientConfigurator::class));
        self::assertFalse($app->has(AwsEcsFargateClientConfigurator::class));
        self::assertFalse($app->has(SessionTracker::class));
    }

    public function testDefaultConfigOfDisabledFeatures(): void
    {
        $app = $this->getApp();

        $config = $app->make('config');

        self::assertSame([
            'enabled' => false,
            'env_var' => 'APP_NAME',
        ], $config->get('easy-bugsnag.app_name'));
        self::assertSame([
            'enabled' => false,
            'meta_storage_filename' => $app->storagePath('aws_ecs_fargate_meta.json'),
            'meta_url' => null,
        ], $config->get('easy-bugsnag.aws_ecs_fargate'));
        self::assertSame([
            'cache_expires_after' => 3600,
            'cache_store' => 'file',
            'enabled' => false,
            'exclude_urls' => [],
            'exclude_urls_delimiter' => '#',
            'queue_job_count_for_sessions' => false,
        ], $config->get('easy-bugsnag.session_tracking'));
    }

    public function testDefaultConfiguratorsOff(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.use_default_configurators' => false,
        ]);

        self::assertFalse($app->has(BasicsClientConfigurator::class));
        self::assertFalse($app->has(RuntimeVersionClientConfigurator::class));
    }

    public function testDisableEntirePackage(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.enabled' => false,
        ]);

        self::assertFalse($app->has(Client::class));
    }

    public function testReportIsSentOnQueueLooping(): void
    {
        $app = $this->getApp();
        $app->make(Client::class)
            ->notifyError('Some error', 'Some message');
        self::assertCount(0, $this->getRequestRecorder()->getReports());

        $app->make('events')
            ->dispatch(new Looping('some-connection', 'some-queue'));

        self::assertCount(1, $this->getRequestRecorder()->getReports());
    }

    public function testSensitiveDataSanitizer(): void
    {
        $app = $this->getApp();
        $client = $app->make(Client::class);
        $client->setMetaData([
            'some-data' => [
                'reference' => '4111111111111111',
            ],
        ]);

        $report = $this->notify($app);

        self::assertSame('411111*REDACTED*1111', $report['metaData']['some-data']['reference']);
    }

    public function testSensitiveDataSanitizerOff(): void
    {
        $app = $this->getApp([
            'easy-bugsnag.sensitive_data_sanitizer.enabled' => false,
        ]);
        $client = $app->make(Client::class);
        $client->setMetaData([
            'some-data' => [
                'reference' => '4111111111111111',
            ],
        ]);

        $report = $this->notify($app);

        self::assertSame('4111111111111111', $report['metaData']['some-data']['reference']);
    }

    public function testSensitiveDataSanitizerRunsAfterOtherConfigurators(): void
    {
        $app = $this->getApp();
        $app->instance('some-configurator', new MetaDataClientConfiguratorStub('4111111111111111'));
        $app->tag('some-configurator', [ConfigTag::ClientConfigurator->value]);

        $report = $this->notify($app);

        self::assertSame(['411111*REDACTED*1111'], $report['metaData']['some-data']['references']);
    }

    public function testSensitiveDataSanitizerWithoutEasyUtilsServiceProvider(): void
    {
        $app = $this->getApp(excludedProviders: [EasyUtilsServiceProvider::class]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage(
            'To use sensitive data sanitization, the package eonx-com/easy-utils must be installed'
        );

        $app->make(Client::class);
    }

    private function notify(Application $app): array
    {
        $client = $app->make(Client::class);
        $client->notifyError('Some error', 'Some message');
        $client->flush();
        $reports = $this->getRequestRecorder()
            ->getReports();
        self::assertCount(1, $reports);

        return $reports[0];
    }
}
