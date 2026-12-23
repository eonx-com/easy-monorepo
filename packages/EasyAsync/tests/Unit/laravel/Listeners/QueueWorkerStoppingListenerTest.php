<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Laravel\Listeners;

use EonX\EasyAsync\Tests\Unit\Laravel\AbstractQueueWorkerTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class QueueWorkerStoppingListenerTest extends AbstractQueueWorkerTestCase
{
    /**
     * @see testWorkerStopIsLogged
     */
    public static function provideWorkerStopData(): iterable
    {
        yield 'Status without reason' => [
            'memory' => 1024,
            'expectedMessage' => 'Worker stopping with status "0"',
        ];

        yield 'Status with reason' => [
            'memory' => 1,
            'expectedMessage' => 'Worker stopping with status "12" (Memory exceeded)',
        ];
    }

    #[DataProvider('provideWorkerStopData')]
    public function testWorkerStopIsLogged(int $memory, string $expectedMessage): void
    {
        self::bootKernel();
        $app = $this->getApp();
        $logHandler = self::createLogHandler($app, 'async');

        self::runWorker($app, memory: $memory);

        self::assertTrue($logHandler->hasWarning($expectedMessage));
    }
}
