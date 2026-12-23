<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Common\Configurator;

use Bugsnag\Client;
use Bugsnag\Configuration;
use Bugsnag\Report;
use EonX\EasyBugsnag\Common\Configurator\AwsEcsFargateClientConfigurator;
use EonX\EasyBugsnag\Common\Factory\ClientFactory;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\WithEnvironmentVariable;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;

#[WithEnvironmentVariable('APP_VERSION')]
#[WithEnvironmentVariable('ECS_CONTAINER_METADATA_URI_V4')]
final class AwsEcsFargateClientConfiguratorTest extends AbstractUnitTestCase
{
    private const string TASK_DATA_DIR = __DIR__ . '/../../../../Fixture/fargate';

    private Filesystem $filesystem;

    private RequestRecorder $recorder;

    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->filesystem = new Filesystem();
        $this->recorder = new RequestRecorder();
        $this->tempDir = \sys_get_temp_dir() . '/' . \uniqid('easy_bugsnag_', true);
        $this->filesystem->mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);

        parent::tearDown();
    }

    public function testAppVersionDefaultsToNullWhenIssue(): void
    {
        $bugsnag = new Client(new Configuration('my-api-key'));
        $configurator = new AwsEcsFargateClientConfigurator('invalid', 'invalid');

        $configurator->configure($bugsnag);

        self::assertArrayNotHasKey('version', $bugsnag->getAppData());
    }

    #[WithEnvironmentVariable('APP_VERSION', '4.5.6')]
    public function testAppVersionFromEnvVarIsUsedInsteadOfImageTag(): void
    {
        $client = $this->createClient('file://' . self::TASK_DATA_DIR . '/task');

        $report = $this->notify($client);

        self::assertSame('4.5.6', $report['app']['version']);
    }

    public function testReportHasAwsErrorWhenIssue(): void
    {
        $bugsnag = new Client(new Configuration('my-api-key'));
        $report = Report::fromPHPThrowable($bugsnag->getConfig(), new RuntimeException('message'));

        new AwsEcsFargateClientConfigurator('invalid', 'invalid')
            ->configure($bugsnag);
        $bugsnag->getPipeline()
            ->execute($report, function (): void {});

        self::assertArrayHasKey('Error', $report->getMetaData()['aws']);
    }

    public function testReportHasErrorWhenTaskDataIsNotJson(): void
    {
        $this->filesystem->dumpFile($this->tempDir . '/task', 'not-json');
        $client = $this->createClient('file://' . $this->tempDir . '/task');

        $report = $this->notify($client);

        self::assertSame([
            'Error' => 'Failed to decode task data.',
        ], $report['metaData']['aws']);
        self::assertArrayNotHasKey('version', $report['app']);
    }

    public function testReportHasErrorWhenUrlIsNotConfigured(): void
    {
        $client = $this->createClient();

        $report = $this->notify($client);

        self::assertSame([
            'Error' => 'Something went wrong...',
        ], $report['metaData']['aws']);
    }

    public function testReportHasNoAppVersionWhenImageHasNoTag(): void
    {
        $this->filesystem->dumpFile(
            $this->tempDir . '/task',
            '{"Containers": [{"Image": "some-registry/some-image"}], "Family": "some-family", "Revision": "7"}'
        );
        $client = $this->createClient('file://' . $this->tempDir . '/task');

        $report = $this->notify($client);

        self::assertArrayNotHasKey('version', $report['app']);
        self::assertSame('some-family:7', $report['metaData']['aws']['TaskDefinition']);
    }

    public function testReportHasTaskDataFromConfiguredUrl(): void
    {
        self::bootKernel(['environment' => 'aws_ecs_fargate']);

        self::getService(Client::class)->notifyError('Some error', 'Some message');

        $report = $this->sendReport();
        self::assertSame([
            'AvailabilityZone' => 'ap-southeast-2a',
            'Cluster' => 'some-cluster',
            'TaskArn' => 'some-task-arn',
            'TaskDefinition' => 'some-family:7',
        ], $report['metaData']['aws']);
        self::assertSame('1.2.3', $report['app']['version']);
        self::assertFileExists(self::$kernel?->getCacheDir() . '/aws_ecs_fargate_meta.json');
    }

    #[WithEnvironmentVariable('ECS_CONTAINER_METADATA_URI_V4', 'file://' . self::TASK_DATA_DIR)]
    public function testReportHasTaskDataFromMetadataUriEnvVar(): void
    {
        $client = $this->createClient();

        $report = $this->notify($client);

        self::assertSame('some-task-arn', $report['metaData']['aws']['TaskArn']);
    }

    public function testTaskDataIsReadFromStorageFileAfterFirstReport(): void
    {
        $this->filesystem->copy(self::TASK_DATA_DIR . '/task', $this->tempDir . '/task');
        $url = 'file://' . $this->tempDir . '/task';
        $this->notify($this->createClient($url));
        $this->filesystem->remove($this->tempDir . '/task');

        $report = $this->notify($this->createClient($url));

        self::assertSame('some-task-arn', $report['metaData']['aws']['TaskArn']);
    }

    private function createClient(?string $url = null): Client
    {
        return new ClientFactory()
            ->setConfigurators([new AwsEcsFargateClientConfigurator($this->tempDir . '/meta.json', $url)])
            ->setHttpClient($this->recorder->createHttpClient())
            ->create('some-api-key');
    }

    private function notify(Client $client): array
    {
        $client->notifyError('Some error', 'Some message');
        $client->flush();
        $reports = $this->recorder->getReports();

        return $reports[\count($reports) - 1];
    }
}
