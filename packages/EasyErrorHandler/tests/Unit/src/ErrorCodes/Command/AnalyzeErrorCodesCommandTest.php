<?php
declare(strict_types=1);

namespace EonX\EasyErrorHandler\Tests\Unit\ErrorCodes\Command;

use EonX\EasyErrorHandler\ErrorCodes\Command\AnalyzeErrorCodesCommand;
use EonX\EasyErrorHandler\ErrorCodes\Processor\ErrorCodesGroupProcessor;
use EonX\EasyErrorHandler\ErrorCodes\Provider\ErrorCodesFromInterfaceProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class AnalyzeErrorCodesCommandTest extends TestCase
{
    public function testExecuteWithoutErrorCodes(): void
    {
        $command = new AnalyzeErrorCodesCommand(
            new ErrorCodesGroupProcessor(100, [new ErrorCodesFromInterfaceProvider()])
        );
        $commandTester = new CommandTester($command);

        $exitCode = $commandTester->execute([]);

        self::assertSame(0, $exitCode);
        self::assertSame("No error code found.\n", $commandTester->getDisplay(true));
    }
}
