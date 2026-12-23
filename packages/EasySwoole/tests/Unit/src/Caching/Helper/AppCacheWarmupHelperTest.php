<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Caching\Helper;

use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;

final class AppCacheWarmupHelperTest extends AbstractUnitTestCase
{
    public function testItDoesNothingWithoutKernel(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            EonX\EasySwoole\Caching\Helper\AppCacheWarmupHelper::warmupCache(null);
            PHP);

        self::assertSame('', $output);
    }

    public function testItOutputsErrorOfFailedWarmup(): void
    {
        $output = ScriptRunner::run(<<<'PHP'
            use EonX\EasySwoole\Caching\Helper\AppCacheWarmupHelper;
            use EonX\EasySwoole\Tests\Stub\Kernel\FrameworkKernelStub;

            AppCacheWarmupHelper::warmupCache(new FrameworkKernelStub(getenv('VAR_DIR'), [getenv('CONFIG_FILENAME')]));
            PHP, [
            'CONFIG_FILENAME' => __DIR__ . '/../../../../Fixture/config/error.php',
            'VAR_DIR' => __DIR__ . '/../../../../../var',
        ]);

        self::assertStringContainsString('[php.swoole] Cache warmup failed: Some config error', $output);
    }
}
