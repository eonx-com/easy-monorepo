<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Application\EasySchedule\Runner;

use EonX\EasySwoole\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySwoole\Tests\Fixture\Runner\ScriptRunner;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;

#[RequiresPhpExtension('openswoole')]
final class EasyScheduleSwooleRunnerTest extends AbstractApplicationTestCase
{
    private const string SCRIPT = <<<'PHP'
        use Carbon\Carbon;
        use EonX\EasySwoole\Caching\Helper\CacheTableHelper;
        use EonX\EasySwoole\Common\Helper\AppRuntimeHelper;
        use EonX\EasySwoole\Common\Runtime\EasySwooleRuntime;
        use Symfony\Component\Console\Application;
        use Symfony\Component\Console\Command\Command;

        Carbon::setTestNow('2026-01-01 10:00:00 UTC');
        AppRuntimeHelper::enableEasyScheduleRunner();
        $application = new Application();
        $application->setAutoExit(false);
        $command = new Command('schedule:run');
        $command->setCode(static function (): int {
            echo 'Schedule is run' . PHP_EOL;
            CacheTableHelper::get('some_table')->set('expired_key', ['expiry' => time() - 1]);

            return Command::SUCCESS;
        });
        method_exists($application, 'addCommand') ? $application->addCommand($command) : $application->add($command);
        $runtime = new EasySwooleRuntime([
            'cache_clear_after_tick_count' => 1,
            'cache_tables' => ['some_table'],
            'disable_dotenv' => true,
            'error_handler' => false,
            'schedule_sleep' => 1,
            ...$_SERVER['APP_RUNTIME_OPTIONS'],
        ]);
        register_shutdown_function(static function (): void {
            echo 'Process is finished with record count ' . count(CacheTableHelper::get('some_table')) . PHP_EOL;
        });

        $runtime->getRunner($application)->run();
        PHP;

    public function testItRunsScheduleOncePerMinuteAndRemovesExpiredRecords(): void
    {
        $socket = @\stream_socket_server('tcp://0.0.0.0:8080');

        if ($socket === false) {
            self::markTestSkipped('The runner always listens on port 8080, but another process uses it.');
        }

        \fclose($socket);
        $server = ScriptRunner::start(self::SCRIPT);

        $server->waitForOutput('Process is finished', 2);

        $output = $server->stop();
        self::assertStringContainsString('- some_table', $output);
        self::assertSame(1, \substr_count($output, 'Schedule is run'));
        self::assertStringContainsString('Process is finished with record count 0', $output);
        self::assertStringNotContainsString('record count 1', $output);
    }
}
