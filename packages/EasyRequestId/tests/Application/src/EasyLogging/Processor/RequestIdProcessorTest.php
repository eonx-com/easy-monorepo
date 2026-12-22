<?php
declare(strict_types=1);

namespace EonX\EasyRequestId\Tests\Application\EasyLogging\Processor;

use EonX\EasyRequestId\Tests\Application\AbstractApplicationTestCase;
use Psr\Log\LoggerInterface;

final class RequestIdProcessorTest extends AbstractApplicationTestCase
{
    public function testInvokeSucceeds(): void
    {
        self::bootKernel();
        self::handleRequest('/request-id', [
            'X-CORRELATION-ID' => 'correlation-id',
            'X-REQUEST-ID' => 'request-id',
        ]);

        self::getContainer()->get(LoggerInterface::class)
            ->info('Some log.');

        $extra = self::getLogRecord('Some log.')->extra;
        self::assertSame('correlation-id', $extra['X-CORRELATION-ID'] ?? null);
        self::assertSame('request-id', $extra['X-REQUEST-ID'] ?? null);
    }
}
