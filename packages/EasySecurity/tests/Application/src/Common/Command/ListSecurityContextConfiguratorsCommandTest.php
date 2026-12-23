<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Application\Common\Command;

use EonX\EasySecurity\Common\Command\ListSecurityContextConfiguratorsCommand;
use EonX\EasySecurity\Common\Configurator\ApiTokenConfigurator;
use EonX\EasySecurity\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySecurity\Tests\Fixture\App\Configurator\ApiKeySecurityContextConfigurator;
use Symfony\Component\Console\Tester\CommandTester;

final class ListSecurityContextConfiguratorsCommandTest extends AbstractApplicationTestCase
{
    public function testExecuteListsOrderPriorityAndClassOfConfigurators(): void
    {
        self::bootKernel();
        $tester = new CommandTester(self::getService(ListSecurityContextConfiguratorsCommand::class));

        $tester->execute([]);

        $output = (string) \preg_replace('/ +/', ' ', $tester->getDisplay());
        self::assertStringContainsString(\sprintf('| 1 | -100 | %s |', ApiTokenConfigurator::class), $output);
        self::assertStringContainsString(\sprintf('| 2 | 0 | %s |', ApiKeySecurityContextConfigurator::class), $output);
    }
}
