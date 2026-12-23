<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Coverage\Resolver;

use EonX\EasyTest\Coverage\Exception\UnableToResolveCoverageException;
use EonX\EasyTest\Coverage\Resolver\TextCoverageResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TextCoverageResolverTest extends TestCase
{
    /**
     * @see testResolveReturnsTheLineCoverageOfTheSummary
     */
    public static function provideReports(): iterable
    {
        yield 'partly covered' => [
            'report' => <<<'TEXT'
                Code Coverage Report:
                  2035-01-02 03:04:05

                 Summary:
                  Classes: 25.00% (1/4)
                  Methods: 50.00% (4/8)
                  Lines:   62.35% (53/85)

                Some\Class
                  Methods: 100.00% ( 2/ 2)   Lines: 100.00% ( 10/ 10)
                TEXT,
            'expectedCoverage' => 62.35,
        ];

        yield 'fully covered' => [
            'report' => '  Lines:   100.00% (85/85)',
            'expectedCoverage' => 100.0,
        ];

        yield 'not covered' => [
            'report' => '  Lines:    0.00% (0/85)',
            'expectedCoverage' => 0.0,
        ];
    }

    public function testResolveFailsWithoutLines(): void
    {
        $sut = new TextCoverageResolver();

        $this->expectException(UnableToResolveCoverageException::class);
        $this->expectExceptionMessage(
            \sprintf('[%s] Given output does not contain "lines:"', TextCoverageResolver::class)
        );

        $sut->resolve('Methods: 50.00% (4/8)');
    }

    public function testResolveFailsWithoutNumber(): void
    {
        $sut = new TextCoverageResolver();

        $this->expectException(UnableToResolveCoverageException::class);
        $this->expectExceptionMessage(
            \sprintf('[%s] Could not match any coverage number in output', TextCoverageResolver::class)
        );

        $sut->resolve('Lines: n/a (0/0)');
    }

    #[DataProvider('provideReports')]
    public function testResolveReturnsTheLineCoverageOfTheSummary(string $report, float $expectedCoverage): void
    {
        $sut = new TextCoverageResolver();

        $result = $sut->resolve($report);

        self::assertSame($expectedCoverage, $result->getCoverage());
        self::assertFalse($result->hasViolations());
        self::assertSame([], $result->getViolations());
    }
}
