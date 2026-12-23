<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Coverage\Resolver;

use EonX\EasyTest\Coverage\Exception\UnableToResolveCoverageException;
use EonX\EasyTest\Coverage\Resolver\CloverCoverageResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CloverCoverageResolverTest extends TestCase
{
    /**
     * @see testResolveFails
     */
    public static function provideInvalidReports(): iterable
    {
        yield 'not XML' => [
            'report' => 'some-text',
        ];

        yield 'no project metrics' => [
            'report' => '<coverage><project/></coverage>',
        ];

        yield 'no covered elements in the project metrics' => [
            'report' => '<coverage><project><metrics elements="2"/></project></coverage>',
        ];

        yield 'no metrics in a file' => [
            'report' => <<<'XML'
                <coverage>
                    <project>
                        <file name="some-file.php"/>
                        <metrics elements="2" coveredelements="1"/>
                    </project>
                </coverage>
                XML,
        ];

        yield 'no covered elements in the metrics of a file' => [
            'report' => <<<'XML'
                <coverage>
                    <project>
                        <file name="some-file.php">
                            <metrics elements="2"/>
                        </file>
                        <metrics elements="2" coveredelements="1"/>
                    </project>
                </coverage>
                XML,
        ];
    }

    public function testResolveClearsLibxmlErrors(): void
    {
        $sut = new CloverCoverageResolver();
        $previousValue = \libxml_use_internal_errors(true);

        try {
            $sut->resolve('some-text');
        } catch (UnableToResolveCoverageException) {
        }

        $errors = \libxml_get_errors();
        self::assertTrue(\libxml_use_internal_errors($previousValue));
        self::assertSame([], $errors);
    }

    #[DataProvider('provideInvalidReports')]
    public function testResolveFails(string $report): void
    {
        $sut = new CloverCoverageResolver();

        $this->expectException(UnableToResolveCoverageException::class);
        $this->expectExceptionMessage(
            \sprintf('[%s] Given output could not be parsed', CloverCoverageResolver::class)
        );

        $sut->resolve($report);
    }

    public function testResolveKeepsTheLibxmlErrorHandling(): void
    {
        $sut = new CloverCoverageResolver();
        $previousValue = \libxml_use_internal_errors(false);

        try {
            $sut->resolve('some-text');
        } catch (UnableToResolveCoverageException) {
        }

        self::assertFalse(\libxml_use_internal_errors($previousValue));
    }

    public function testResolveReturnsFullCoverageWithoutElements(): void
    {
        $sut = new CloverCoverageResolver();

        $result = $sut->resolve(
            '<coverage><project><metrics elements="0" coveredelements="0"/></project></coverage>'
        );

        self::assertSame(100.0, $result->getCoverage());
        self::assertFalse($result->hasViolations());
    }

    public function testResolveReturnsTheUncoveredLinesOfEachFile(): void
    {
        $sut = new CloverCoverageResolver();

        $result = $sut->resolve(<<<'XML'
            <coverage>
                <project>
                    <file name="covered.php">
                        <line num="1" type="stmt" count="1"/>
                        <metrics elements="1" coveredelements="1"/>
                    </file>
                    <package name="some-package">
                        <file name="partly-covered.php">
                            <line num="2" type="stmt" count="1"/>
                            <line num="4" type="stmt" count="0"/>
                            <line num="6" type="stmt" count="0"/>
                            <metrics elements="3" coveredelements="1"/>
                        </file>
                    </package>
                    <metrics elements="4" coveredelements="2"/>
                </project>
            </coverage>
            XML);

        self::assertSame(50.0, $result->getCoverage());
        self::assertTrue($result->hasViolations());
        self::assertSame(['File: partly-covered.php', 'Line: 4', 'Line: 6'], $result->getViolations());
    }
}
