<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Unit\AppMetric\Client;

use EonX\EasyServerless\AppMetric\Client\AppMetricClient;
use EonX\EasyServerless\AppMetric\ValueObject\AppMetric;
use EonX\EasyServerless\Tests\Unit\AbstractUnitTestCase;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;

final class AppMetricClientTest extends AbstractUnitTestCase
{
    /**
     * @see testSendMetricSucceeds
     */
    public static function provideNamespaces(): iterable
    {
        yield 'empty namespace' => ['', null, '[appMetric][some-metric]', '', ['some-key' => 'some-value']];

        yield 'namespace of client' => [
            'client',
            null,
            '[appMetric][client_some-metric]',
            'client',
            ['client_some-key' => 'some-value'],
        ];

        yield 'namespace of metric' => [
            'client',
            'metric',
            '[appMetric][metric_some-metric]',
            'metric',
            ['metric_some-key' => 'some-value'],
        ];

        yield 'no namespace' => [null, null, '[appMetric][some-metric]', null, ['some-key' => 'some-value']];
    }

    #[DataProvider('provideNamespaces')]
    public function testSendMetricSucceeds(
        ?string $clientNamespace,
        ?string $metricNamespace,
        string $expectedMessage,
        ?string $expectedNamespace,
        array $expectedDimensions,
    ): void {
        $testHandler = new TestHandler();
        $sut = new AppMetricClient(new Logger('some-channel', [$testHandler]), $clientNamespace);

        $sut->sendMetric(AppMetric::create('some-metric', ['some-key' => 'some-value'], $metricNamespace));

        $records = $testHandler->getRecords();
        self::assertCount(1, $records);
        self::assertSame($expectedMessage, $records[0]->message);
        self::assertSame([
            'appMetric' => [
                'dimensions' => $expectedDimensions,
                'name' => 'some-metric',
                'namespace' => $expectedNamespace,
            ],
        ], $records[0]->context);
    }

    public function testSendMetricsBatchSendsEachMetric(): void
    {
        $testHandler = new TestHandler();
        $sut = new AppMetricClient(new Logger('some-channel', [$testHandler]));

        $sut->sendMetricsBatch([AppMetric::create('first'), AppMetric::create('second')]);

        self::assertSame(
            ['[appMetric][first]', '[appMetric][second]'],
            \array_map(static fn(LogRecord $record): string => $record->message, $testHandler->getRecords())
        );
    }
}
