<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Application\Common\Listener;

use EonX\EasyErrorHandler\Tests\Application\AbstractApplicationTestCase;
use RuntimeException;

final class ConsoleErrorListenerTest extends AbstractApplicationTestCase
{
    public function testInvokeReportsCommandFailure(): void
    {
        self::bootKernel();

        self::executeCommand('app:fail');

        $records = self::getLogger()->getErrorHandlerRecords();
        self::assertCount(1, $records);
        self::assertSame('Some command failure', $records[0]['message']);
        self::assertSame(RuntimeException::class, $records[0]['context']['exception']['class']);
    }
}
