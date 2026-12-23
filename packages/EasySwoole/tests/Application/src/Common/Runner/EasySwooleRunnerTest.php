<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\Common\Runner;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\ResponseInterface;

#[RequiresPhpExtension('openswoole')]
final class EasySwooleRunnerTest extends AbstractApplicationTestCase
{
    private const string FIXTURE_DIR = __DIR__ . '/../../../../Fixture';

    private const string SCRIPT = <<<'PHP'
        use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
        use EonX\EasySwoole\Tests\Fixture\App\Kernel\ApplicationKernel;

        set_error_handler(static function (int $level, string $message): bool {
            echo 'Warning: ' . $message . PHP_EOL;

            return true;
        }, E_WARNING);

        if (getenv('IS_PROCESS_GROUP_SEPARATE') === '1') {
            posix_setpgid(0, 0);
        }

        $runtime = new EasySwooleRuntime([
            'callbacks' => [
                'unknownEvent' => static function (): void {},
                'shutdown' => static function (): void {
                    echo 'Shutdown callback' . PHP_EOL;
                },
            ],
            'disable_dotenv' => true,
            'error_handler' => false,
            ...json_decode(getenv('RUNTIME_OPTIONS'), true),
        ]);
        register_shutdown_function(static function (): void {
            echo 'Process is finished' . PHP_EOL;
        });
        $kernel = new ApplicationKernel(getenv('KERNEL_ENVIRONMENT'), getenv('KERNEL_DEBUG') === '1');

        echo 'Exit code: ' . $runtime->getRunner($kernel)->run() . PHP_EOL;
        PHP;

    private const int START_TIMEOUT_SECONDS = 30;

    private string $fswatchTriggerFilename;

    private int $port;

    private ?ScriptRunner $server = null;

    private string $socketFilename;

    protected function setUp(): void
    {
        parent::setUp();

        $filenamePrefix = \sys_get_temp_dir() . '/easy-swoole-' . \bin2hex(\random_bytes(4));
        $this->fswatchTriggerFilename = $filenamePrefix . '.fswatch';
        $this->socketFilename = $filenamePrefix . '.sock';
    }

    protected function tearDown(): void
    {
        $this->server?->stop();
        new Filesystem()
            ->remove([$this->fswatchTriggerFilename, $this->socketFilename]);

        parent::tearDown();
    }

    /**
     * @see testItRespondsWithErrorWhenApplicationIsInvalid
     */
    public static function provideDebugModes(): iterable
    {
        yield 'debug' => [
            'isDebug' => true,
            'expectedError' => 'non-existent parameter "app.some_missing_parameter"',
        ];

        yield 'no debug' => [
            'isDebug' => false,
            'expectedError' => 'Internal Server Error',
        ];
    }

    /**
     * @see testItDisablesHotReload
     */
    public static function provideInvalidHotReloadConfigs(): iterable
    {
        yield 'no directories' => [
            'dirs' => ['/some-missing-dir'],
            'extensions' => ['.php'],
            'path' => self::FIXTURE_DIR . '/bin:/usr/bin:/bin',
            'expectedOutput' => 'No directories to watch, hot reload disabled',
        ];

        yield 'no extensions' => [
            'dirs' => [self::FIXTURE_DIR],
            'extensions' => [],
            'path' => self::FIXTURE_DIR . '/bin:/usr/bin:/bin',
            'expectedOutput' => 'No extensions to watch, hot reload disabled',
        ];

        yield 'no fswatch' => [
            'dirs' => [self::FIXTURE_DIR],
            'extensions' => ['.php'],
            'path' => self::FIXTURE_DIR . '/bin_without_fswatch',
            'expectedOutput' => 'fswatch not found, hot reload disabled',
        ];
    }

    /**
     * @see testItRespondsWithContent
     */
    public static function provideResponseContents(): iterable
    {
        yield 'buffered output' => [
            'path' => '/buffered-output',
            'headers' => [],
            'expectedStatusCode' => 200,
            'expectedContent' => 'Echoed. Returned.',
        ];

        yield 'file' => [
            'path' => '/file',
            'headers' => [],
            'expectedStatusCode' => 200,
            'expectedContent' => "Some file content.\n",
        ];

        yield 'part of file' => [
            'path' => '/file',
            'headers' => [
                'Range' => 'bytes=5-8',
            ],
            'expectedStatusCode' => 206,
            'expectedContent' => 'file',
        ];

        yield 'streamed response' => [
            'path' => '/streamed',
            'headers' => [],
            'expectedStatusCode' => 200,
            'expectedContent' => 'Echoed. Streamed.',
        ];
    }

    public function testItCreatesCacheTablesAndRemovesExpiredRecords(): void
    {
        $this->startServer([
            'cache_clear_after_tick_count' => 1,
            'cache_tables' => ['some_table'],
        ]);

        $firstResponse = $this->request('/cache-table');
        $secondResponse = $this->request('/cache-table');

        self::assertSame(['before' => 0, 'after' => 1], $firstResponse->toArray());
        self::assertSame(['before' => 0, 'after' => 1], $secondResponse->toArray());
    }

    /**
     * @param string[] $dirs
     * @param string[] $extensions
     */
    #[DataProvider('provideInvalidHotReloadConfigs')]
    public function testItDisablesHotReload(array $dirs, array $extensions, string $path, string $expectedOutput): void
    {
        $this->startServer([
            'hot_reload_dirs' => $dirs,
            'hot_reload_enabled' => true,
            'hot_reload_extensions' => $extensions,
        ], env: ['PATH' => $path]);

        $response = $this->request('/some-text');

        self::assertSame(200, $response->getStatusCode());
        $output = $this->stopServer();
        self::assertStringContainsString($expectedOutput, $output);
        self::assertStringNotContainsString('HotReload enabled', $output);
    }

    public function testItDispatchesWorkerEvents(): void
    {
        $this->startServer();

        $output = $this->stopServer();

        self::assertStringContainsString('AWS CloudHSM is initialized', $output);
        self::assertStringContainsString('Stopping worker 0', $output);
        self::assertStringContainsString(
            \sprintf('Worker 0 of the server on port %d is started', $this->port),
            $output
        );
        self::assertStringContainsString(
            \sprintf('Worker 0 of the server on port %d is stopped', $this->port),
            $output
        );
    }

    public function testItReloadsWorkersWhenWatchedFileChanges(): void
    {
        $this->startServer([
            'hot_reload_dirs' => [self::FIXTURE_DIR . '/app', '/some-missing-dir', self::FIXTURE_DIR . '/bin'],
            'hot_reload_enabled' => true,
            'hot_reload_extensions' => ['.php'],
        ], env: [
            'FSWATCH_TRIGGER_FILENAME' => $this->fswatchTriggerFilename,
            'PATH' => self::FIXTURE_DIR . '/bin:/usr/bin:/bin',
            'WORKER_STOP_DELAY' => '1000000',
        ]);

        new Filesystem()
            ->touch($this->fswatchTriggerFilename);
        $this->server->waitForOutput('Starting worker 0', 2);
        $this->server->waitForOutput('Process is finished');

        $fixtureDir = (string) \realpath(self::FIXTURE_DIR);
        $output = $this->stopServer();
        self::assertStringContainsString('HotReload enabled', $output);
        self::assertStringContainsString(
            \sprintf('Monitoring changes in following dirs: %1$s/app, %1$s/bin' . \PHP_EOL, $fixtureDir),
            $output
        );
        self::assertStringContainsString(\sprintf('File %s/bin/some.php updated', $fixtureDir), $output);
        self::assertStringNotContainsString('ignored.txt', $output);
        self::assertSame(1, \substr_count($output, 'Reloading server...'));
    }

    public function testItReportsErrorAfterResponse(): void
    {
        $this->startServer(environment: 'easy_error_handler');

        $response = $this->request('/some-text?terminate-listener-failure=1');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Some long text.', $response->getContent());
        self::assertStringContainsString('Some terminate listener error', $this->stopServer());
    }

    public function testItRespondsInChunks(): void
    {
        $this->startServer(['response_chunk_size' => 4]);

        $response = $this->request('/some-text');

        self::assertSame(['chunked'], $response->getHeaders()['transfer-encoding']);
        self::assertSame('Some long text.', $response->getContent());
    }

    /**
     * @param array<string, string> $headers
     */
    #[DataProvider('provideResponseContents')]
    public function testItRespondsWithContent(
        string $path,
        array $headers,
        int $expectedStatusCode,
        string $expectedContent,
    ): void {
        $this->startServer();

        $response = $this->request($path, headers: $headers);

        self::assertSame($expectedStatusCode, $response->getStatusCode());
        self::assertSame($expectedContent, $response->getContent());
    }

    public function testItRespondsWithCookies(): void
    {
        $this->startServer();

        $response = $this->request('/cookies');

        // Only some OpenSwoole versions send Max-Age, and the case of the attributes depends on the version too
        $cookies = \array_map(
            static fn(string $cookie): string => (string) \preg_replace('/ max-age=\d+;/', '', \strtolower($cookie)),
            $response->getHeaders()['set-cookie']
        );
        self::assertSame([
            'encoded=a%3ab; expires=fri, 01-jan-2100 00:00:00 gmt; path=/some-path; domain=example.com; secure; '
            . 'httponly; samesite=strict',
            'raw=a:b; path=/',
        ], $cookies);
    }

    public function testItRespondsWithErrorFromErrorHandler(): void
    {
        $this->startServer(environment: 'easy_error_handler');

        $response = $this->request('/exception-listener-failure');

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('Oops, something went wrong.', $response->toArray(false)['message']);
        self::assertStringContainsString('Some exception listener error', $this->stopServer());
    }

    #[DataProvider('provideDebugModes')]
    public function testItRespondsWithErrorWhenApplicationIsInvalid(bool $isDebug, string $expectedError): void
    {
        $this->startServer(environment: 'invalid_config', isDebug: $isDebug);

        $response = $this->request('/some-text');

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString($expectedError, (string) $response->toArray(false)['error']);
        $isErrorInOutput = \str_contains($this->stopServer(), 'app.some_missing_parameter');
        self::assertSame($isDebug === false, $isErrorInOutput);
    }

    public function testItRespondsWithErrorWithoutErrorHandler(): void
    {
        $this->startServer();

        $response = $this->request('/exception-listener-failure');

        self::assertSame(500, $response->getStatusCode());
        self::assertSame(['application/json'], $response->getHeaders(false)['content-type']);
        self::assertSame(['error' => 'Internal Server Error'], $response->toArray(false));
        self::assertStringContainsString('Some exception listener error', $this->stopServer());
    }

    public function testItRespondsWithHeaders(): void
    {
        $this->startServer();

        $response = $this->request('/headers');

        self::assertSame(['text/csv; charset=UTF-8'], $response->getHeaders()['content-type']);
        self::assertSame(['first', 'second'], $response->getHeaders()['x-some-header']);
    }

    public function testItServesNextRequestAfterErrorInTerminateListener(): void
    {
        $this->startServer();

        $firstResponse = $this->request('/some-text?terminate-listener-failure=1');
        $secondResponse = $this->request('/some-text');

        self::assertSame(200, $firstResponse->getStatusCode());
        self::assertSame('Some long text.', $firstResponse->getContent());
        self::assertSame('Some long text.', $secondResponse->getContent());
    }

    public function testItServesRequest(): void
    {
        $this->startServer();

        $response = $this->request('/request?foo=bar', 'POST', 'name=value');

        self::assertSame([
            'content' => ['name' => 'value'],
            'isEasySwooleEnabled' => true,
            'method' => 'POST',
            'query' => ['foo' => 'bar'],
            'startTimeZone' => 'UTC',
            'workerId' => 0,
        ], $response->toArray());
        $output = $this->stopServer();
        self::assertStringContainsString('Shutdown callback', $output);
        self::assertStringContainsString('Exit code: 0', $output);
        self::assertStringNotContainsString('unknown event types', $output);
    }

    #[RequiresPhpExtension('curl')]
    public function testItServesUnixSocket(): void
    {
        $this->startServer([
            'host' => $this->socketFilename,
            'port' => 0,
            'sock_type' => \SWOOLE_SOCK_UNIX_STREAM,
        ]);

        $response = $this->request('/some-text', socketFilename: $this->socketFilename);

        self::assertSame('Some long text.', $response->getContent());
    }

    public function testItServesWithoutDefaultCallbacks(): void
    {
        $this->startServer([
            'use_default_callbacks' => false,
        ], expectedOutput: 'Will automatically remove expired records after 10000 requests');

        $response = $this->request('/some-text');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringNotContainsString('Starting worker', $this->stopServer());
    }

    public function testItStopsWorkerWhenApplicationStateIsCompromised(): void
    {
        // Without a manager process, OpenSwoole sends the stop signal to the whole process group
        $this->startServer(environment: 'request_limits', env: ['IS_PROCESS_GROUP_SEPARATE' => '1']);

        $responses = [$this->request('/some-text'), $this->request('/some-text')];

        self::assertSame('Some long text.', $responses[0]->getContent());
        self::assertSame('Some long text.', $responses[1]->getContent());
        $output = (string) $this->server->wait();
        $this->server = null;
        self::assertStringContainsString('Stopping worker 0', $output);
        self::assertStringContainsString('Exit code: 0', $output);
    }

    private static function getFreePort(): int
    {
        $socket = \stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        $name = (string) \stream_socket_get_name($socket, false);
        \fclose($socket);

        return (int) \explode(':', $name)[1];
    }

    /**
     * @param array<string, string> $headers
     */
    private function request(
        string $path,
        string $method = 'GET',
        string $body = '',
        array $headers = [],
        ?string $socketFilename = null,
    ): ResponseInterface {
        $response = HttpClient::create()
            ->request($method, \sprintf('http://127.0.0.1:%d%s', $this->port, $path), [
                'bindto' => $socketFilename ?? '0',
                'body' => $body,
                'headers' => [
                    'Connection' => 'close',
                    ...$headers,
                ],
                'timeout' => 10,
            ]);
        // Finish the request before the server stops
        $response->getContent(false);

        return $response;
    }

    /**
     * @param array<string, string> $env
     */
    private function startServer(
        array $options = [],
        string $environment = 'test',
        bool $isDebug = false,
        array $env = [],
        string $expectedOutput = 'Starting worker 0',
    ): void {
        $this->port = self::getFreePort();
        $this->server = ScriptRunner::start(self::SCRIPT, [
            'KERNEL_DEBUG' => $isDebug ? '1' : '',
            'KERNEL_ENVIRONMENT' => $environment,
            'RUNTIME_OPTIONS' => \json_encode([
                'host' => '127.0.0.1',
                // One process, so the worker code is in the coverage too
                'mode' => \SWOOLE_BASE,
                'port' => $this->port,
                'settings' => [
                    'group' => \posix_getgrgid(\posix_getegid())['name'] ?? '',
                    'max_request' => 0,
                    // The timer of this setting delays the shutdown
                    'max_request_execution_time' => 0,
                    'user' => \posix_getpwuid(\posix_geteuid())['name'] ?? '',
                    'worker_num' => 1,
                ],
                ...$options,
            ], \JSON_THROW_ON_ERROR),
            ...$env,
        ]);
        $this->server->waitForOutput($expectedOutput);
        $this->waitForAddress(
            isset($options['host']) ? 'unix://' . $options['host'] : 'tcp://127.0.0.1:' . $this->port
        );
    }

    private function stopServer(): string
    {
        $output = (string) $this->server?->stop();
        $this->server = null;

        return $output;
    }

    private function waitForAddress(string $address): void
    {
        $deadline = \microtime(true) + self::START_TIMEOUT_SECONDS;

        while (\microtime(true) < $deadline) {
            $socket = @\stream_socket_client($address);

            if ($socket !== false) {
                \fclose($socket);

                return;
            }

            \usleep(10_000);
        }

        self::fail(\sprintf('The server does not listen on %s. Output: %s', $address, $this->server?->stop()));
    }
}
