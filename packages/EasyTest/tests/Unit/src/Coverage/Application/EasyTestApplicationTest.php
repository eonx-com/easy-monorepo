<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Coverage\Application;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

final class EasyTestApplicationTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempDir = \sprintf('%s/easy_test_%s', \sys_get_temp_dir(), \bin2hex(\random_bytes(8)));
        $filesystem = new Filesystem();
        $filesystem->mkdir($this->tempDir);
    }

    protected function tearDown(): void
    {
        $filesystem = new Filesystem();
        $filesystem->remove($this->tempDir);

        parent::tearDown();
    }

    /**
     * @see testCheckCoverageReturnsTheExitCode
     */
    public static function provideCoverageLimits(): iterable
    {
        yield 'coverage is higher than the limit' => [
            'limit' => '69.99',
            'expectedExitCode' => 0,
            'expectedOutput' => '[OK]',
        ];

        yield 'coverage is equal to the limit' => [
            'limit' => '70',
            'expectedExitCode' => 0,
            'expectedOutput' => '[OK]',
        ];

        yield 'coverage is lower than the limit' => [
            'limit' => '70.01',
            'expectedExitCode' => 1,
            'expectedOutput' => '[ERROR]',
        ];
    }

    #[DataProvider('provideCoverageLimits')]
    public function testCheckCoverageReturnsTheExitCode(
        string $limit,
        int $expectedExitCode,
        string $expectedOutput,
    ): void {
        $process = $this->runBinary([
            'easy-test:check-coverage',
            __DIR__ . '/../../../../Fixture/Coverage/coverage_70.clover',
            '--coverage=' . $limit,
        ]);

        self::assertSame($expectedExitCode, $process->getExitCode(), $process->getErrorOutput());
        self::assertStringContainsString($expectedOutput, $process->getOutput());
    }

    public function testItShowsItsNameAndVersion(): void
    {
        $process = $this->runBinary(['--version']);

        self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
        self::assertMatchesRegularExpression('/^easy-test \d+\.\d+\.\d+$/', \trim($process->getOutput()));
    }

    /**
     * @param string[] $arguments
     */
    private function runBinary(array $arguments): Process
    {
        $process = new Process(
            [\PHP_BINARY, \dirname(__DIR__, 5) . '/bin/easy-test', ...$arguments],
            InstalledVersions::getRootPackage()['install_path'],
            [
                'TMPDIR' => $this->tempDir,
            ]
        );
        $process->run();

        return $process;
    }
}
