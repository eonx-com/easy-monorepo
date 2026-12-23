<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\EasyLogging\Processor;

use DateTimeImmutable;
use EonX\EasySwoole\EasyLogging\Processor\SwooleWorkerIdProcessor;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class SwooleWorkerIdProcessorTest extends AbstractUnitTestCase
{
    /**
     * @see testItAddsWorkerIdToContext
     */
    public static function provideRequests(): iterable
    {
        yield 'no request' => [
            'request' => null,
            'expectedContext' => ['some' => 'context'],
        ];

        yield 'request with worker id' => [
            'request' => new Request(attributes: ['easy_swoole_worker_id' => 2]),
            'expectedContext' => [
                'some' => 'context',
                'X-SWOOLE-WORKER-ID' => 2,
            ],
        ];

        yield 'request without worker id' => [
            'request' => new Request(),
            'expectedContext' => ['some' => 'context'],
        ];
    }

    #[DataProvider('provideRequests')]
    public function testItAddsWorkerIdToContext(?Request $request, array $expectedContext): void
    {
        $record = new LogRecord(
            new DateTimeImmutable(),
            'some-channel',
            Level::Debug,
            'Some message',
            ['some' => 'context']
        );
        $sut = new SwooleWorkerIdProcessor(new RequestStack($request === null ? [] : [$request]));

        $result = $sut($record);

        self::assertSame($expectedContext, $result->context);
        self::assertSame('Some message', $result->message);
    }
}
