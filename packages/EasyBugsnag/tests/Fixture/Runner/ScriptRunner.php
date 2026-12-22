<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Fixture\Runner;

use Composer\InstalledVersions;
use PHPUnit\Runner\CodeCoverage;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\PhpProcess;

final class ScriptRunner
{
    private const string SCRIPT = <<<'PHP'
        <?php
        ini_set('display_errors', 'stderr');
        require 'vendor/autoload.php';

        if (getenv('COVERAGE_FILE') !== '') {
            $filter = new SebastianBergmann\CodeCoverage\Filter();
            $filter->includeFiles(unserialize(file_get_contents(getenv('COVERAGE_FILE'))));
            $coverage = new SebastianBergmann\CodeCoverage\CodeCoverage(
                (new SebastianBergmann\CodeCoverage\Driver\Selector())->forLineCoverage($filter),
                $filter
            );
            $coverage->start('process');
        }

        %s

        if (isset($coverage)) {
            register_shutdown_function(static function () use ($coverage): void {
                $coverage->stop();
                file_put_contents(getenv('COVERAGE_FILE'), serialize($coverage));
            });
        }
        PHP;

    public static function run(string $script): string
    {
        $codeCoverage = CodeCoverage::instance();
        $filesystem = new Filesystem();
        $coverageFile = '';

        if ($codeCoverage->isActive()) {
            $coverageFile = $filesystem->tempnam(\sys_get_temp_dir(), 'coverage');
            $filesystem->dumpFile(
                $coverageFile,
                \serialize($codeCoverage->codeCoverage()->filter()->files())
            );
        }

        $process = new PhpProcess(
            \sprintf(self::SCRIPT, $script),
            InstalledVersions::getRootPackage()['install_path'],
            [
                'COVERAGE_FILE' => $coverageFile,
            ]
        );
        $process->mustRun();

        if ($coverageFile !== '') {
            /** @var \SebastianBergmann\CodeCoverage\CodeCoverage $processCoverage */
            $processCoverage = \unserialize($filesystem->readFile($coverageFile));
            $codeCoverage->codeCoverage()
                ->merge($processCoverage);
            $filesystem->remove($coverageFile);
        }

        return $process->getOutput();
    }
}
