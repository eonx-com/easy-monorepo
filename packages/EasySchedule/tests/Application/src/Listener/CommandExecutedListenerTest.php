<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Application\Listener;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasySchedule\Tests\Application\AbstractApplicationTestCase;
use EonX\EasySchedule\Tests\Fixture\App\Command\SomeCommand;
use EonX\EasySchedule\Tests\Fixture\App\Entity\SomeEntity;
use PHPUnit\Framework\Attributes\TestWith;

final class CommandExecutedListenerTest extends AbstractApplicationTestCase
{
    #[TestWith(['test', true], 'disabled by default')]
    #[TestWith(['test_clear_entity_manager', false], 'enabled')]
    public function testInvokeClearsEveryEntityManagerOnlyWhenEnabled(string $environment, bool $isManaged): void
    {
        self::bootKernel([
            'environment' => $environment,
        ]);
        $managerRegistry = self::getService(ManagerRegistry::class);
        $defaultManager = $managerRegistry->getManager('default');
        $secondaryManager = $managerRegistry->getManager('secondary');
        $defaultEntity = new SomeEntity();
        $secondaryEntity = new SomeEntity();
        $defaultManager->persist($defaultEntity);
        $secondaryManager->persist($secondaryEntity);
        self::getSchedule()->command(SomeCommand::class);

        self::runSchedule();

        self::assertSame($isManaged, $defaultManager->contains($defaultEntity));
        self::assertSame($isManaged, $secondaryManager->contains($secondaryEntity));
    }
}
