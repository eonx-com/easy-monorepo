<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Aws\Runtime;

use EonX\EasyServerless\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;

final class ServerlessSymfonyRuntimeTest extends AbstractUnitTestCase
{
    private const string SCRIPT = <<<'PHP'
        use AsyncAws\Core\Credentials\NullProvider;
        use AsyncAws\SecretsManager\SecretsManagerClient;
        use EonX\EasyServerless\Aws\Helper\SecretsHelper;
        use EonX\EasyServerless\Aws\Runtime\ServerlessSymfonyRuntime;
        use Symfony\Component\HttpClient\MockHttpClient;
        use Symfony\Component\HttpClient\Response\MockResponse;

        $httpClient = new MockHttpClient(static fn () => new MockResponse(json_encode([
            'SecretString' => '{"SOME_AWS_SECRET":"aws-value"}',
        ])));
        (new ReflectionProperty(SecretsHelper::class, 'secretsManager'))->setValue(
            null,
            new SecretsManagerClient(['region' => 'ap-southeast-2'], new NullProvider(), $httpClient)
        );
        $options = json_decode(getenv('RUNTIME_OPTIONS'), true);

        new ServerlessSymfonyRuntime($options);
        new ServerlessSymfonyRuntime($options);

        echo json_encode([
            'aws' => $_ENV['SOME_AWS_SECRET'] ?? null,
            'json' => $_ENV['SOME_SECOND_SECRET'] ?? null,
            'requestCount' => $httpClient->getRequestsCount(),
        ]);
        PHP;

    /**
     * @see testSecretsAreNotLoadedOutsideRemoteLambda
     */
    public static function provideEnvOutsideRemoteLambda(): iterable
    {
        yield 'local Lambda' => [
            [
                'AWS_SAM_LOCAL' => 'true',
                'LAMBDA_TASK_ROOT' => '/var/task',
            ],
        ];

        yield 'no Lambda' => [[]];
    }

    public function testSecretsAreLoadedOnceInRemoteLambda(): void
    {
        $process = self::createRuntimes([
            'LAMBDA_TASK_ROOT' => '/var/task',
        ]);

        self::assertSame('{"aws":"aws-value","json":"second-value","requestCount":1}', $process->getOutput());
        self::assertStringContainsString(
            'Found secret to resolve from SecretsManager: SOME_AWS_SECRETS => resolve:secrets_manager:some-secret',
            $process->getErrorOutput()
        );
        self::assertStringContainsString(
            'Found secret to resolve from local filesystem: SOME_JSON_SECRETS => resolve:json_files:',
            $process->getErrorOutput()
        );
        self::assertStringNotContainsString('Loading secret', $process->getErrorOutput());
    }

    #[DataProvider('provideEnvOutsideRemoteLambda')]
    public function testSecretsAreNotLoadedOutsideRemoteLambda(array $env): void
    {
        $process = self::createRuntimes($env);

        self::assertSame('{"aws":null,"json":null,"requestCount":0}', $process->getOutput());
        self::assertSame('', $process->getErrorOutput());
    }

    public function testSecretsLoadedInRemoteLambdaAreLoggedWhenVerbose(): void
    {
        $process = self::createRuntimes([
            'LAMBDA_TASK_ROOT' => '/var/task',
        ], [
            'easy_serverless.aws_helper_verbose' => true,
        ]);

        self::assertStringContainsString('Start loading secrets...', $process->getErrorOutput());
        self::assertStringContainsString('Loading secret SOME_AWS_SECRET...', $process->getErrorOutput());
        self::assertStringContainsString('Loading secret SOME_SECOND_SECRET...', $process->getErrorOutput());
        self::assertStringNotContainsString('aws-value', $process->getErrorOutput());
    }

    /**
     * @param array<string, string> $env
     * @param array<string, bool> $options
     */
    private static function createRuntimes(array $env, array $options = []): Process
    {
        return ScriptRunner::run(self::SCRIPT, [
            'RUNTIME_OPTIONS' => \json_encode([
                'disable_dotenv' => true,
                'error_handler' => false,
                ...$options,
            ], \JSON_THROW_ON_ERROR),
            'SOME_AWS_SECRETS' => 'resolve:secrets_manager:some-secret',
            'SOME_JSON_SECRETS' => 'resolve:json_files:' . __DIR__ . '/../../../../Fixture/secret/second',
            ...$env,
        ]);
    }
}
