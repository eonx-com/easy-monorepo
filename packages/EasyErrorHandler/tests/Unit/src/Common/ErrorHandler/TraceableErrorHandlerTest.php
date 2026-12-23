<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\Common\ErrorHandler;

use EonX\EasyErrorHandler\Common\ErrorHandler\ErrorHandler;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandler;
use EonX\EasyErrorHandler\Common\Factory\ErrorResponseFactory;
use EonX\EasyErrorHandler\Common\Strategy\ChainVerboseStrategy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class TraceableErrorHandlerTest extends TestCase
{
    /**
     * @see testSupportsFormat
     */
    public static function provideSupportsFormatData(): iterable
    {
        yield 'Decorated handler supports format' => [
            'accept' => 'application/json',
            'expectedSupportsFormat' => true,
        ];

        yield 'Decorated handler does not support format' => [
            'accept' => 'text/html',
            'expectedSupportsFormat' => false,
        ];
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function testIsVerbose(bool $isVerbose): void
    {
        $sut = new TraceableErrorHandler(self::createErrorHandler($isVerbose));

        $result = $sut->isVerbose();

        self::assertSame($isVerbose, $result);
    }

    #[DataProvider('provideSupportsFormatData')]
    public function testSupportsFormat(string $accept, bool $expectedSupportsFormat): void
    {
        $sut = new TraceableErrorHandler(self::createErrorHandler(false));

        $result = $sut->supportsFormat(Request::create('/', server: ['HTTP_ACCEPT' => $accept]));

        self::assertSame($expectedSupportsFormat, $result);
    }

    private static function createErrorHandler(bool $isVerbose): ErrorHandler
    {
        return new ErrorHandler(new ErrorResponseFactory(), [], [], new ChainVerboseStrategy([], $isVerbose));
    }
}
