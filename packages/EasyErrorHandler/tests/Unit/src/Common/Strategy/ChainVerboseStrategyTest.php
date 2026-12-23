<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\Strategy;

use EonX\EasyErrorHandler\Common\Strategy\ChainVerboseStrategy;
use EonX\EasyErrorHandler\Tests\Stub\Driver\VerboseStrategyDriverStub;
use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class ChainVerboseStrategyTest extends TestCase
{
    /**
     * @see testIsVerbose
     */
    public static function provideIsVerboseData(): iterable
    {
        yield 'Driver with lower priority decides' => [
            'drivers' => [new VerboseStrategyDriverStub(false, 10), new VerboseStrategyDriverStub(true, -10)],
            'defaultIsVerbose' => false,
            'expectedIsVerbose' => true,
        ];

        yield 'Next driver decides when first one does not' => [
            'drivers' => [new VerboseStrategyDriverStub(null, -10), new VerboseStrategyDriverStub(true, 10)],
            'defaultIsVerbose' => false,
            'expectedIsVerbose' => true,
        ];

        yield 'Default value when no driver decides' => [
            'drivers' => [new VerboseStrategyDriverStub(null)],
            'defaultIsVerbose' => true,
            'expectedIsVerbose' => true,
        ];

        yield 'Driver overrides default value' => [
            'drivers' => [new VerboseStrategyDriverStub(false)],
            'defaultIsVerbose' => true,
            'expectedIsVerbose' => false,
        ];

        yield 'Object that is not a driver is skipped' => [
            'drivers' => [new stdClass(), new VerboseStrategyDriverStub(true)],
            'defaultIsVerbose' => false,
            'expectedIsVerbose' => true,
        ];
    }

    #[DataProvider('provideIsVerboseData')]
    public function testIsVerbose(array $drivers, bool $defaultIsVerbose, bool $expectedIsVerbose): void
    {
        $sut = new ChainVerboseStrategy($drivers, $defaultIsVerbose);

        $sut->setThrowable(new Exception('Some message'));

        self::assertSame($expectedIsVerbose, $sut->isVerbose());
    }
}
