<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Common\Helper;

use EonX\EasySwoole\Common\Helper\AppRuntimeHelper;
use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AppRuntimeHelperTest extends AbstractUnitTestCase
{
    private array $server = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->server = $_SERVER;
        unset($_SERVER['APP_RUNTIME'], $_SERVER['APP_RUNTIME_OPTIONS']);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;

        parent::tearDown();
    }

    /**
     * @see testItSetsOption
     */
    public static function provideOptions(): iterable
    {
        yield 'app cache warmup' => [
            'setOption' => AppRuntimeHelper::enableAppCacheWarmup(...),
            'expectedOptions' => ['app_cache_warmup_enabled' => true],
        ];

        yield 'cache clear after tick count' => [
            'setOption' => static fn() => AppRuntimeHelper::setCacheClearAfterTickCount(5),
            'expectedOptions' => ['cache_clear_after_tick_count' => 5],
        ];

        yield 'cache tables' => [
            'setOption' => static fn() => AppRuntimeHelper::setCacheTables(['some_table']),
            'expectedOptions' => ['cache_tables' => ['some_table']],
        ];

        yield 'callbacks' => [
            'setOption' => static fn() => AppRuntimeHelper::setCallbacks(['start' => 'trim']),
            'expectedOptions' => ['callbacks' => ['start' => 'trim']],
        ];

        yield 'env var name' => [
            'setOption' => static fn() => AppRuntimeHelper::setEnvVarName('SOME_ENV'),
            'expectedOptions' => ['env_var_name' => 'SOME_ENV'],
        ];

        yield 'host' => [
            'setOption' => static fn() => AppRuntimeHelper::setHost('127.0.0.1'),
            'expectedOptions' => ['host' => '127.0.0.1'],
        ];

        yield 'hot reload' => [
            'setOption' => static fn() => AppRuntimeHelper::setHotReloadEnabled(true),
            'expectedOptions' => ['hot_reload_enabled' => true],
        ];

        yield 'hot reload directories' => [
            'setOption' => static fn() => AppRuntimeHelper::setHotReloadDirs(['/some-dir']),
            'expectedOptions' => ['hot_reload_dirs' => ['/some-dir']],
        ];

        yield 'hot reload extensions' => [
            'setOption' => static fn() => AppRuntimeHelper::setHotReloadExtensions(['.php']),
            'expectedOptions' => ['hot_reload_extensions' => ['.php']],
        ];

        yield 'JSON secrets' => [
            'setOption' => static fn() => AppRuntimeHelper::setJsonSecrets(['SOME_SECRET']),
            'expectedOptions' => ['json_secrets' => ['SOME_SECRET']],
        ];

        yield 'mode' => [
            'setOption' => static fn() => AppRuntimeHelper::setMode(1),
            'expectedOptions' => ['mode' => 1],
        ];

        yield 'port' => [
            'setOption' => static fn() => AppRuntimeHelper::setPort(9000),
            'expectedOptions' => ['port' => 9000],
        ];

        yield 'response chunk size' => [
            'setOption' => static fn() => AppRuntimeHelper::setResponseChunkSize(1024),
            'expectedOptions' => ['response_chunk_size' => 1024],
        ];

        yield 'schedule runner' => [
            'setOption' => AppRuntimeHelper::enableEasyScheduleRunner(...),
            'expectedOptions' => ['EASY_SCHEDULE_ENABLED' => true],
        ];

        yield 'settings' => [
            'setOption' => static fn() => AppRuntimeHelper::setSettings(['worker_num' => 2]),
            'expectedOptions' => ['settings' => ['worker_num' => 2]],
        ];

        yield 'socket type' => [
            'setOption' => static fn() => AppRuntimeHelper::setSockType(3),
            'expectedOptions' => ['sock_type' => 3],
        ];

        yield 'SSL certificate env var name' => [
            'setOption' => static fn() => AppRuntimeHelper::setSslCertEnvVarName('SOME_CERT'),
            'expectedOptions' => ['ssl_cert_env_var_name' => 'SOME_CERT'],
        ];

        yield 'SSL key env var name' => [
            'setOption' => static fn() => AppRuntimeHelper::setSslKeyEnvVarName('SOME_KEY'),
            'expectedOptions' => ['ssl_key_env_var_name' => 'SOME_KEY'],
        ];

        yield 'default callbacks' => [
            'setOption' => static fn() => AppRuntimeHelper::setUseDefaultCallbacks(false),
            'expectedOptions' => ['use_default_callbacks' => false],
        ];

        yield 'worker stop wait event' => [
            'setOption' => static fn() => AppRuntimeHelper::setWorkerStopWaitEvent(false),
            'expectedOptions' => ['worker_stop_wait_event' => false],
        ];
    }

    public function testEnableRuntime(): void
    {
        AppRuntimeHelper::enableRuntime();

        self::assertSame(EasySwooleRuntime::class, $_SERVER['APP_RUNTIME']);
    }

    public function testGetOptionReturnsDefault(): void
    {
        self::assertNull(AppRuntimeHelper::getOption('some_option'));
        self::assertSame('some-default', AppRuntimeHelper::getOption('some_option', 'some-default'));
    }

    #[DataProvider('provideOptions')]
    public function testItSetsOption(callable $setOption, array $expectedOptions): void
    {
        AppRuntimeHelper::addOptions(['other_option' => 'other-value']);

        $setOption();

        self::assertSame([
            'other_option' => 'other-value',
            ...$expectedOptions,
        ], $_SERVER['APP_RUNTIME_OPTIONS']);
        $name = (string) \array_key_first($expectedOptions);
        self::assertSame($expectedOptions[$name], AppRuntimeHelper::getOption($name));
    }

    public function testOnEnvVarsLoadedKeepsOtherCallbacks(): void
    {
        AppRuntimeHelper::setCallbacks(['start' => 'trim']);

        AppRuntimeHelper::onEnvVarsLoaded('strtolower');

        self::assertSame([
            'start' => 'trim',
            'envVarsLoaded' => 'strtolower',
        ], AppRuntimeHelper::getOption('callbacks'));
    }
}
