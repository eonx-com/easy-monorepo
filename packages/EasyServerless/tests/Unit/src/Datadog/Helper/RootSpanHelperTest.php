<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\Datadog\Helper;

use EonX\EasyServerless\Datadog\Helper\RootSpanHelper;
use EonX\EasyServerless\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

use function DDTrace\root_span;

final class RootSpanHelperTest extends AbstractUnitTestCase
{
    /**
     * @see testIsJitEnabled
     */
    public static function provideJitEnabledData(): iterable
    {
        yield 'status, on' => [['jit' => ['on' => true]], 'disable', '0', true];
        yield 'status, off even if ini enables it' => [['jit' => ['on' => false]], 'tracing', '64M', false];
        yield 'status without jit' => [[], 'tracing', '64M', false];
        yield 'no status, tracing with buffer' => [false, 'tracing', '64M', true];
        yield 'no status, numeric with buffer' => [false, '1255', '64M', true];
        yield 'no status, tracing without buffer' => [false, 'tracing', '0', false];
        yield 'no status, disable' => [false, 'disable', '64M', false];
        yield 'no status, off (empty ini value)' => [false, '', '64M', false];
        yield 'no status, 0' => [false, '0', '64M', false];
        yield 'no status, ini missing' => [false, false, false, false];
    }

    /**
     * @see testIsOpcacheEnabled
     */
    public static function provideOpcacheEnabledData(): iterable
    {
        yield 'status, enabled' => [['opcache_enabled' => true], false, '0', '0', 'cli', true];
        yield 'status, disabled' => [['opcache_enabled' => false], true, '1', '1', 'fpm-fcgi', false];
        yield 'no status, extension not loaded' => [false, false, '1', '1', 'fpm-fcgi', false];
        yield 'no status, fpm, enabled' => [false, true, '1', '0', 'fpm-fcgi', true];
        yield 'no status, fpm, disabled' => [false, true, '0', '1', 'fpm-fcgi', false];
        yield 'no status, cli, enable_cli on' => [false, true, '1', '1', 'cli', true];
        yield 'no status, cli, enable_cli off' => [false, true, '1', '0', 'cli', false];
        yield 'no status, cli, enable off overrides enable_cli' => [false, true, '0', '1', 'cli', false];
    }

    /**
     * @see testGetPhpRuntimeInfoReturnsOpcacheInfo
     */
    public static function provideOpcacheIniSettings(): iterable
    {
        yield 'disabled' => [
            [
                'display_errors' => '0',
                'log_errors' => '0',
                'opcache.enable' => '0',
                'opcache.enable_cli' => '1',
                'opcache.jit' => 'tracing',
                'opcache.jit_buffer_size' => '64M',
                'opcache.restrict_api' => '/some-path',
            ],
            'false',
            'false',
        ];

        yield 'enabled' => [
            [
                'opcache.enable' => '1',
                'opcache.enable_cli' => '1',
                'opcache.jit' => 'disable',
            ],
            'true',
            'false',
        ];

        yield 'enabled with JIT, status is restricted' => [
            [
                'display_errors' => '0',
                'log_errors' => '0',
                'opcache.enable' => '1',
                'opcache.enable_cli' => '1',
                'opcache.jit' => 'tracing',
                'opcache.jit_buffer_size' => '64M',
                'opcache.restrict_api' => '/some-path',
            ],
            'true',
            'true',
        ];

        yield 'enabled, status is restricted' => [
            [
                'opcache.enable' => '1',
                'opcache.enable_cli' => '1',
                'opcache.jit' => 'disable',
                'opcache.restrict_api' => '/some-path',
            ],
            'true',
            'false',
        ];
    }

    #[RunInSeparateProcess]
    public function testAddPhpRuntimeInfoAddsTagsAndMetricsToRootSpan(): void
    {
        if (\extension_loaded('ddtrace')) {
            self::markTestSkipped('The ddtrace extension is loaded');
        }

        require_once __DIR__ . '/../../../../Fixture/ddtrace/ddtrace.php';
        $rootSpan = root_span();
        self::assertNotNull($rootSpan);
        $rootSpan->meta['existing.tag'] = 'value';
        $rootSpan->metrics['existing.metric'] = 1;

        RootSpanHelper::addPhpRuntimeInfo();

        self::assertSame(['existing.tag' => 'value', ...RootSpanHelper::getPhpRuntimeInfo()], $rootSpan->meta);
        self::assertSame(['existing.metric' => 1, 'php.version_id' => \PHP_VERSION_ID], $rootSpan->metrics);
    }

    public function testAddPhpRuntimeInfoIsNoOpWithoutDdTrace(): void
    {
        if (\extension_loaded('ddtrace')) {
            self::markTestSkipped('The ddtrace extension is loaded');
        }

        RootSpanHelper::addPhpRuntimeInfo();

        $this->addToAssertionCount(1);
    }

    #[DataProvider('provideOpcacheIniSettings')]
    #[RequiresPhpExtension('Zend OPcache')]
    public function testGetPhpRuntimeInfoReturnsOpcacheInfo(
        array $iniSettings,
        string $expectedOpcacheEnabled,
        string $expectedJitEnabled,
    ): void {
        $process = ScriptRunner::run(
            'echo json_encode(EonX\EasyServerless\Datadog\Helper\RootSpanHelper::getPhpRuntimeInfo());',
            iniSettings: $iniSettings
        );

        /** @var array<string, string> $runtimeInfo */
        $runtimeInfo = \json_decode($process->getOutput(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame($expectedOpcacheEnabled, $runtimeInfo['php.opcache.enabled']);
        self::assertSame($expectedJitEnabled, $runtimeInfo['php.opcache.jit.enabled']);
        self::assertSame('', $process->getErrorOutput());
    }

    public function testGetPhpRuntimeInfoSucceeds(): void
    {
        $runtimeInfo = RootSpanHelper::getPhpRuntimeInfo();

        self::assertSame(\PHP_VERSION, $runtimeInfo['php.version']);
        self::assertSame(\PHP_SAPI, $runtimeInfo['php.sapi']);
        self::assertSame(\PHP_OS_FAMILY, $runtimeInfo['php.os']);
        self::assertSame((string) \ini_get('memory_limit'), $runtimeInfo['php.memory_limit']);
        self::assertSame((string) \ini_get('max_execution_time'), $runtimeInfo['php.max_execution_time']);
        self::assertContains($runtimeInfo['php.opcache.enabled'], ['true', 'false']);
        self::assertContains($runtimeInfo['php.opcache.jit.enabled'], ['true', 'false']);

        if ($runtimeInfo['php.opcache.enabled'] === 'false') {
            self::assertSame('false', $runtimeInfo['php.opcache.jit.enabled']);
        }

        if (\PHP_EXTRA_VERSION !== '') {
            self::assertSame(\PHP_EXTRA_VERSION, $runtimeInfo['php.extra_version']);
        }

        if (\PHP_EXTRA_VERSION === '') {
            self::assertArrayNotHasKey('php.extra_version', $runtimeInfo);
        }

        foreach (\array_keys($runtimeInfo) as $key) {
            self::assertStringStartsWith('php.', $key);
        }
    }

    public function testGetPhpRuntimeMetricsSucceeds(): void
    {
        $runtimeMetrics = RootSpanHelper::getPhpRuntimeMetrics();

        self::assertSame(['php.version_id' => \PHP_VERSION_ID], $runtimeMetrics);
    }

    /**
     * @param array{jit?: array{on?: bool}}|false $opcacheStatus
     */
    #[DataProvider('provideJitEnabledData')]
    public function testIsJitEnabled(
        array|false $opcacheStatus,
        string|false $jit,
        string|false $jitBufferSize,
        bool $expected,
    ): void {
        $result = RootSpanHelper::isJitEnabled($opcacheStatus, $jit, $jitBufferSize);

        self::assertSame($expected, $result);
    }

    /**
     * @param array{opcache_enabled?: bool}|false $opcacheStatus
     */
    #[DataProvider('provideOpcacheEnabledData')]
    public function testIsOpcacheEnabled(
        array|false $opcacheStatus,
        bool $extensionLoaded,
        string|false $enable,
        string|false $enableCli,
        string $sapi,
        bool $expected,
    ): void {
        $result = RootSpanHelper::isOpcacheEnabled($opcacheStatus, $extensionLoaded, $enable, $enableCli, $sapi);

        self::assertSame($expected, $result);
    }
}
