<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\EasyBugsnag\Configurator;

use Bugsnag\Client;
use Bugsnag\Configuration;
use Bugsnag\Report;
use EonX\EasySwoole\EasyBugsnag\Configurator\SwooleWorkerIdClientConfigurator;
use EonX\EasySwoole\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

final class SwooleWorkerIdClientConfiguratorTest extends AbstractUnitTestCase
{
    /**
     * @see testItAddsWorkerIdToReport
     */
    public static function provideRequests(): iterable
    {
        yield 'no request' => [
            'request' => null,
            'expectedMetaData' => [],
        ];

        yield 'request with worker id' => [
            'request' => new Request(attributes: ['easy_swoole_worker_id' => 2]),
            'expectedMetaData' => [
                'swoole' => [
                    'workerId' => 2,
                ],
            ],
        ];

        yield 'request without worker id' => [
            'request' => new Request(),
            'expectedMetaData' => [],
        ];
    }

    #[DataProvider('provideRequests')]
    public function testItAddsWorkerIdToReport(?Request $request, array $expectedMetaData): void
    {
        $requestStack = new RequestStack($request === null ? [] : [$request]);
        $configuration = new Configuration('some-api-key');
        $client = new Client($configuration);
        $report = Report::fromNamedError($configuration, 'Some error');
        $sut = new SwooleWorkerIdClientConfigurator($requestStack, 5);

        $sut->configure($client);

        $client->getPipeline()
            ->execute($report, static function (): void {});
        self::assertSame($expectedMetaData, $report->getMetaData());
        self::assertSame(5, $sut->getPriority());
    }
}
