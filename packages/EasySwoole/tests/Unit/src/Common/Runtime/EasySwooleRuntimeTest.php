<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\src\Common\Runtime;

use EonX\EasySwoole\Common\Enum\SwooleRunnerEvent;
use EonX\EasySwoole\Common\Helper\OptionHelper;
use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Stub\Kernel\FrameworkKernelStub;
use EonX\EasySwoole\Tests\Stub\Kernel\KernelStub;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Component\Console\Application;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Runtime\Runner\Symfony\ConsoleApplicationRunner;

final class EasySwooleRuntimeTest extends AbstractUnitTestCase
{
    private const string APP_RUNTIME_MODE = 'APP_RUNTIME_MODE';

    private array $envBackup = [];

    private string|false $runtimeModeEnvVarBackup = false;

    private array $serverBackup = [];

    private string $varDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envBackup = $_ENV;
        $this->serverBackup = $_SERVER;
        $this->runtimeModeEnvVarBackup = \getenv(self::APP_RUNTIME_MODE);
        $this->varDir = \sys_get_temp_dir() . '/easy-swoole-runtime-test-' . \bin2hex(\random_bytes(4));

        // The host or CI may export APP_RUNTIME_MODE
        \putenv(self::APP_RUNTIME_MODE);
        unset($_ENV[self::APP_RUNTIME_MODE], $_SERVER[self::APP_RUNTIME_MODE]);
    }

    protected function tearDown(): void
    {
        // The runtime also writes Swoole options and the EasyBugsnag server param in getRunner()
        $_ENV = $this->envBackup;
        $_SERVER = $this->serverBackup;
        \putenv(
            $this->runtimeModeEnvVarBackup === false
                ? self::APP_RUNTIME_MODE
                : \sprintf('%s=%s', self::APP_RUNTIME_MODE, $this->runtimeModeEnvVarBackup)
        );
        OptionHelper::setOptions([]);
        new Filesystem()
            ->remove($this->varDir);

        parent::tearDown();
    }

    public function testGetRunnerDoesNotOverrideRuntimeModeSetInEnv(): void
    {
        $_ENV[self::APP_RUNTIME_MODE] = 'custom=1';
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner(new KernelStub());

        self::assertSame('custom=1', $_ENV[self::APP_RUNTIME_MODE]);
        self::assertArrayNotHasKey(self::APP_RUNTIME_MODE, $_SERVER);
    }

    public function testGetRunnerDoesNotOverrideRuntimeModeSetInServer(): void
    {
        $_SERVER[self::APP_RUNTIME_MODE] = 'custom=1';
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner(new KernelStub());

        self::assertSame('custom=1', $_SERVER[self::APP_RUNTIME_MODE]);
        self::assertArrayNotHasKey(self::APP_RUNTIME_MODE, $_ENV);
    }

    public function testGetRunnerDoesNotOverrideRuntimeModeSetViaPutenv(): void
    {
        \putenv('APP_RUNTIME_MODE=custom=1');
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner(new KernelStub());

        self::assertSame('custom=1', \getenv(self::APP_RUNTIME_MODE));
        self::assertArrayNotHasKey(self::APP_RUNTIME_MODE, $_ENV);
        self::assertArrayNotHasKey(self::APP_RUNTIME_MODE, $_SERVER);
    }

    public function testGetRunnerDoesNotSetRuntimeModeForConsoleApplication(): void
    {
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner(new Application());

        self::assertFalse(\getenv(self::APP_RUNTIME_MODE));
        self::assertArrayNotHasKey(self::APP_RUNTIME_MODE, $_ENV);
        self::assertArrayNotHasKey(self::APP_RUNTIME_MODE, $_SERVER);
    }

    public function testGetRunnerMakesHtmlErrorsUseHtmlRendererAfterCacheWarmup(): void
    {
        $kernel = new FrameworkKernelStub($this->varDir);
        $runtime = new EasySwooleRuntime([
            'app_cache_warmup_enabled' => true,
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner($kernel);
        $response = $kernel->handle(
            Request::create('/nonexistent-path', Request::METHOD_GET, server: ['HTTP_ACCEPT' => 'text/html'])
        );

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('The server returned a "404 Not Found".', (string) $response->getContent());
        self::assertStringNotContainsString(NotFoundHttpException::class, (string) $response->getContent());
    }

    #[RequiresPhpExtension('openswoole')]
    public function testGetRunnerResolvesSettingsFromEnvVars(): void
    {
        $_ENV['SWOOLE_SETTING_MAX_REQUEST'] = '5';
        $_SERVER['SWOOLE_SETTING_WORKER_NUM'] = '2';
        $_SERVER['SWOOLE_SETTING_USER'] = '';
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
            'settings' => [
                'max_request' => 10,
                'reactor_num' => 3,
            ],
        ]);

        $runtime->getRunner(new KernelStub());

        $settings = OptionHelper::getArray('settings');
        self::assertSame('5', $settings['max_request']);
        self::assertSame(3, $settings['reactor_num']);
        self::assertSame('www-data', $settings['user']);
        self::assertSame('2', $settings['worker_num']);
        self::assertTrue($_SERVER['easy_bugsnag.resolve_request_in_cli']);
    }

    public function testGetRunnerReturnsSymfonyRunnerForConsoleApplication(): void
    {
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $result = $runtime->getRunner(new Application());

        self::assertInstanceOf(ConsoleApplicationRunner::class, $result);
    }

    public function testGetRunnerSetsHttpRuntimeModeBeforeEnvVarsLoadedCallback(): void
    {
        $applicationInCallback = null;
        $runtimeModeInCallback = null;
        $kernel = new KernelStub();
        $runtime = new EasySwooleRuntime([
            'callbacks' => [
                SwooleRunnerEvent::EnvVarsLoaded->value => static function (array $server, object $application) use (
                    &$applicationInCallback,
                    &$runtimeModeInCallback,
                ): void {
                    $applicationInCallback = $application;
                    $runtimeModeInCallback = $server[self::APP_RUNTIME_MODE] ?? null;
                },
            ],
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner($kernel);

        self::assertSame($kernel, $applicationInCallback);
        self::assertSame('web=1&worker=1', $runtimeModeInCallback);
        self::assertSame('web=1&worker=1', \getenv(self::APP_RUNTIME_MODE));
        self::assertSame('web=1&worker=1', $_ENV[self::APP_RUNTIME_MODE]);
        self::assertSame('web=1&worker=1', $_SERVER[self::APP_RUNTIME_MODE]);
    }

    public function testGetRunnerSetsHttpRuntimeModeWhenRuntimeModeIsEmpty(): void
    {
        $_ENV[self::APP_RUNTIME_MODE] = '';
        $_SERVER[self::APP_RUNTIME_MODE] = '';
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
        ]);

        $runtime->getRunner(new KernelStub());

        self::assertSame('web=1&worker=1', $_ENV[self::APP_RUNTIME_MODE]);
        self::assertSame('web=1&worker=1', $_SERVER[self::APP_RUNTIME_MODE]);
    }

    public function testGetRunnerUsesDefaultSettingsWithoutExtension(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Common\Helper\OptionHelper;
            use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
            use EonX\EasySwoole\Tests\Stub\Kernel\KernelStub;

            $_SERVER['SWOOLE_SETTING_WORKER_NUM'] = '5';
            $runtime = new EasySwooleRuntime([
                'disable_dotenv' => true,
                'error_handler' => false,
            ]);

            $runtime->getRunner(new KernelStub());

            echo json_encode(OptionHelper::getArray('settings'));
            PHP, disabledExtension: 'openswoole');

        self::assertSame([
            'daemonize' => 0,
            'group' => 'www-data',
            'user' => 'www-data',
            'document_root' => '/var/www/public',
            'enable_static_handler' => true,
            'reactor_num' => 1,
            'worker_num' => 1,
            'max_request' => 500,
            'max_request_execution_time' => 30,
            'log_level' => 4,
        ], \json_decode($output, true));
    }

    public function testItDoesNotOutputEnvVarsWhenOutputIsDisabled(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
            use Symfony\Component\Console\Application;

            $_SERVER['SECRET_TEST'] = '{"TEST":"test"}';
            $runtime = new EasySwooleRuntime([
                'disable_dotenv' => true,
                'env_var_output_enabled' => false,
                'error_handler' => false,
            ]);

            $runtime->getRunner(new Application());

            echo $_SERVER['TEST'];
            PHP);

        self::assertSame('test', $output);
    }

    public function testItIgnoresMissingDotenvFileOfDefaultEnvironment(): void
    {
        unset($_ENV['APP_ENV'], $_SERVER['APP_ENV']);
        $runtime = new EasySwooleRuntime([
            'disable_dotenv' => true,
            'error_handler' => false,
            'project_dir' => $this->varDir,
        ]);

        $runtime->getRunner(new KernelStub());

        self::assertSame('local', $_SERVER['APP_ENV']);
        self::assertArrayNotHasKey('dotenv_path', OptionHelper::getOptions());
    }

    public function testItLoadsDotenvFileOfEnvironment(): void
    {
        new Filesystem()
            ->dumpFile($this->varDir . '/envs/some.env', "SOME_DOTENV_VAR=some-value\nOTHER_DOTENV_VAR=other-value\n");

        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
            use Symfony\Component\Console\Application;

            $_SERVER['SOME_ENV'] = 'SOME';
            $runtime = new EasySwooleRuntime([
                'env_var_name' => 'SOME_ENV',
                'error_handler' => false,
                'project_dir' => getenv('PROJECT_DIR'),
            ]);

            $runtime->getRunner(new Application());

            echo $_SERVER['SOME_DOTENV_VAR'];
            PHP, ['PROJECT_DIR' => $this->varDir]);

        self::assertStringContainsString(
            '[php.swoole] Loading env var SOME_DOTENV_VAR from envs/some.env' . \PHP_EOL,
            $output
        );
        self::assertStringContainsString(
            '[php.swoole] Loading env var OTHER_DOTENV_VAR from envs/some.env' . \PHP_EOL,
            $output
        );
        self::assertStringEndsWith('some-value', $output);
    }
}
