<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\Runner;

use Symfony\Component\Filesystem\Filesystem;

final class TestCaseRunner
{
    private const string SCRIPT = <<<'PHP'
        EonX\EasyTest\Tests\Fixture\Autoloader\ClassHidingAutoloader::hide(%s);
        $exitCode = (new PHPUnit\TextUI\Application())->run(%s);
        echo 'Exit code: ' . $exitCode;
        PHP;

    /**
     * @param class-string<\PHPUnit\Framework\TestCase> $testCaseClass
     * @param string[] $options
     */
    public static function run(string $testCaseClass, array $options = [], string $hiddenClass = ''): string
    {
        $filesystem = new Filesystem();
        $directory = \sprintf('%s/easy_test_%s', \sys_get_temp_dir(), \bin2hex(\random_bytes(8)));
        $testFile = $directory . '/SomeTest.php';
        $filesystem->dumpFile(
            $testFile,
            \sprintf('<?php final class SomeTest extends \\%s {}', $testCaseClass)
        );
        $arguments = [
            'phpunit',
            '--colors=never',
            '--do-not-cache-result',
            '--no-configuration',
            ...$options,
            $testFile,
        ];

        try {
            return ScriptRunner::run(\sprintf(
                self::SCRIPT,
                \var_export($hiddenClass, true),
                \var_export($arguments, true)
            ));
        } finally {
            $filesystem->remove($directory);
        }
    }
}
