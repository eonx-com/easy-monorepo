<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Coverage\Command;

use EonX\EasyTest\Coverage\Exception\UnableToLoadCoverageException;
use EonX\EasyTest\Coverage\Exception\UnableToResolveCoverageException;
use EonX\EasyTest\Coverage\Loader\FilesystemCoverageLoader;
use EonX\EasyTest\Coverage\Resolver\CloverCoverageResolver;
use EonX\EasyTest\Coverage\Resolver\TextCoverageResolver;
use EonX\EasyTest\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class CheckCoverageCommandTest extends AbstractUnitTestCase
{
    /**
     * @see testCheckCoverage
     */
    public static function providerCheckCoverage(): iterable
    {
        yield 'Txt file but coverage too low' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/coverage_70.txt',
                '--coverage' => 71,
            ],
            '[ERROR] Coverage "70%" is lower than expectation "71%"',
        ];

        yield 'Txf file and good coverage' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/coverage_70.txt',
                '--coverage' => 70,
            ],
            '[OK] Yeah nah yeah nah yeah!! Good coverage mate! "70%"',
        ];

        yield 'Clover file but coverage too low' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/coverage_70.clover',
                '--coverage' => 71,
            ],
            '[ERROR] Coverage "70%" is lower than expectation "71%"',
        ];

        yield 'Clover file but coverage too low and violations are shown' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/coverage_70.clover',
                '--coverage' => 71,
            ],
            <<<TEXT
Violations
----------

 File: /var/www/src/Foo/Bar/Baz.php
 Line: 57
 Line: 58
 Line: 59
 Line: 100
TEXT,
        ];

        yield 'Clover file and good coverage' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/coverage_70.clover',
                '--coverage' => 70,
            ],
            '[OK] Yeah nah yeah nah yeah!! Good coverage mate! "70%"',
        ];
    }

    /**
     * @see testCheckCoverageExceptions
     */
    public static function providerCheckCoverageExceptions(): iterable
    {
        yield 'File not found' => [
            [
                'file' => 'invalid-file.txt',
                '--coverage' => 100,
            ],
            UnableToLoadCoverageException::class,
            \sprintf('[%s] Given path "invalid-file.txt" not found', FilesystemCoverageLoader::class),
        ];

        yield 'Txt file but no coverage' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/no_coverage.txt',
                '--coverage' => 100,
            ],
            UnableToResolveCoverageException::class,
            \sprintf('[%s] Given output does not contain "lines:"', TextCoverageResolver::class),
        ];

        yield 'Txt file and Lines but no coverage' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/lines_but_no_coverage.txt',
                '--coverage' => 100,
            ],
            UnableToResolveCoverageException::class,
            \sprintf('[%s] Could not match any coverage number in output', TextCoverageResolver::class),
        ];

        yield 'Clover file but wrong format' => [
            [
                'file' => __DIR__ . '/../../../../Fixture/Coverage/wrong_format.clover',
                '--coverage' => 100,
            ],
            UnableToResolveCoverageException::class,
            \sprintf('[%s] Given output could not be parsed', CloverCoverageResolver::class),
        ];
    }

    /**
     * @throws \Exception
     */
    #[DataProvider('providerCheckCoverage')]
    public function testCheckCoverage(array $inputs, string $expectedOutput): void
    {
        $output = $this->executeCommand('easy-test:check-coverage', $inputs);

        self::assertStringContainsString($expectedOutput, $output);
    }

    /**
     * @throws \Exception
     */
    public function testCheckCoverageDoesNotShowViolationsForATextReport(): void
    {
        $output = $this->executeCommand('easy-test:check-coverage', [
            'file' => __DIR__ . '/../../../../Fixture/Coverage/coverage_70.txt',
            '--coverage' => 71,
        ]);

        self::assertStringNotContainsString('Violations', $output);
    }

    /**
     * @phpstan-param class-string<\Throwable> $expectedException
     *
     * @throws \Exception
     */
    #[DataProvider('providerCheckCoverageExceptions')]
    public function testCheckCoverageExceptions(array $inputs, string $expectedException, string $expectedMessage): void
    {
        $this->expectException($expectedException);
        $this->expectExceptionMessage($expectedMessage);

        $this->executeCommand('easy-test:check-coverage', $inputs);
    }
}
