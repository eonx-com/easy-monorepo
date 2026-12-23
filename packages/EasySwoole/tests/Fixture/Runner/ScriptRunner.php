<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Fixture\Runner;

use Composer\InstalledVersions;
use PHPUnit\Runner\CodeCoverage;
use RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

/**
 * Forked processes run the shutdown functions too, so each process writes its own coverage file.
 */
final readonly class ScriptRunner
{
    private const string COVERAGE_FILTER_FILENAME = 'filter';

    private const array COVERAGE_INI_SETTINGS = ['pcov.directory', 'pcov.enabled', 'pcov.exclude', 'xdebug.mode'];

    private const string SCRIPT = <<<'PHP'
        <?php
        ini_set('display_errors', 'stderr');
        // openswoole/core < 22.2 has deprecated code in the file that Composer loads
        $errorReporting = error_reporting(E_ALL & ~E_DEPRECATED);
        require 'vendor/autoload.php';
        error_reporting($errorReporting);

        $saveCoverage = static function (): void {};

        if (getenv('COVERAGE_DIR') !== '') {
            $filter = new SebastianBergmann\CodeCoverage\Filter();
            $filter->includeFiles(unserialize(file_get_contents(getenv('COVERAGE_DIR') . '/filter')));
            $coverage = new SebastianBergmann\CodeCoverage\CodeCoverage(
                (new SebastianBergmann\CodeCoverage\Driver\Selector())->forLineCoverage($filter),
                $filter
            );
            $coverage->start('process');
            $saveCoverage = static function () use ($coverage): void {
                $coverage->stop();
                file_put_contents(getenv('COVERAGE_DIR') . '/coverage-' . getmypid(), serialize($coverage));
            };
            register_shutdown_function($saveCoverage);
        }

        // For scripts with coroutines that never end: with them, OpenSwoole reports a deadlock and Xdebug fails when
        // PHP shuts down
        $exitWithoutShutdown = static function () use ($saveCoverage): never {
            $saveCoverage();
            pcntl_exec('/usr/bin/true');
        };

        %s
        PHP;

    private function __construct(
        private Process $process,
        private string $workingDir,
    ) {}

    /**
     * @param array<string, string> $env
     */
    public static function run(string $script, array $env = [], ?string $disabledExtension = null): string
    {
        $runner = self::start($script, $env, $disabledExtension);
        $output = $runner->wait();

        if ($runner->process->isSuccessful() === false) {
            throw new RuntimeException($output . $runner->process->getErrorOutput());
        }

        return $output;
    }

    /**
     * @param array<string, string> $env
     */
    public static function start(string $script, array $env = [], ?string $disabledExtension = null): self
    {
        $filesystem = new Filesystem();
        $workingDir = $filesystem->tempnam(\sys_get_temp_dir(), 'easy-swoole');
        $filesystem->remove($workingDir);
        $filesystem->mkdir($workingDir);
        $codeCoverage = CodeCoverage::instance();
        $command = [\PHP_BINARY];

        if ($codeCoverage->isActive()) {
            $filesystem->dumpFile(
                $workingDir . '/' . self::COVERAGE_FILTER_FILENAME,
                \serialize($codeCoverage->codeCoverage()->filter()->files())
            );

            foreach (self::COVERAGE_INI_SETTINGS as $name) {
                $value = (string) \ini_get($name);

                if ($value !== '') {
                    \array_push($command, '-d', $name . '=' . $value);
                }
            }
        }

        if ($disabledExtension !== null) {
            $filesystem->dumpFile($workingDir . '/php.ini', self::createIniWithoutExtension($disabledExtension));
            \array_push($command, '-c', $workingDir . '/php.ini');
            $env['PHP_INI_SCAN_DIR'] = '';
        }

        $process = new Process(
            $command,
            InstalledVersions::getRootPackage()['install_path'],
            [
                'COVERAGE_DIR' => $codeCoverage->isActive() ? $workingDir : '',
                ...$env,
            ],
            \sprintf(self::SCRIPT, $script)
        );
        $process->start();

        return new self($process, $workingDir);
    }

    public function stop(): string
    {
        if ($this->process->isRunning()) {
            $this->process->stop();
        }

        return $this->finish();
    }

    public function wait(): string
    {
        $this->process->wait();

        return $this->finish();
    }

    public function waitForOutput(string $expectedOutput, int $count = 1): void
    {
        $isOutputFound = fn(): bool => \substr_count($this->process->getOutput(), $expectedOutput) >= $count;

        // The callback of waitUntil() runs only for new output
        if ($isOutputFound() === false && $this->process->waitUntil($isOutputFound) === false) {
            throw new RuntimeException($this->finish() . $this->process->getErrorOutput());
        }
    }

    private static function createIniWithoutExtension(string $extension): string
    {
        $filenames = [
            \php_ini_loaded_file(),
            ...\array_map(\trim(...), \explode(',', (string) \php_ini_scanned_files())),
        ];
        $ini = \implode(\PHP_EOL, \array_map(
            static fn(string $filename): string => (string) \file_get_contents($filename),
            \array_filter($filenames)
        ));

        return (string) \preg_replace(\sprintf('/^\s*extension\s*=.*%s.*$/m', $extension), '', $ini);
    }

    private function finish(): string
    {
        $codeCoverage = CodeCoverage::instance();

        if ($codeCoverage->isActive() && \is_dir($this->workingDir)) {
            foreach (new Finder()->in($this->workingDir)->files()->name('coverage-*') as $file) {
                /** @var \SebastianBergmann\CodeCoverage\CodeCoverage $processCoverage */
                $processCoverage = \unserialize($file->getContents());
                $codeCoverage->codeCoverage()
                    ->merge($processCoverage);
            }
        }

        new Filesystem()
            ->remove($this->workingDir);

        return $this->process->getOutput();
    }
}
