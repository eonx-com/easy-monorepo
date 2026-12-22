<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Application\Doctrine\Checker;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyServerless\Doctrine\Checker\ManagersChecker;
use EonX\EasyServerless\Tests\Application\AbstractApplicationTestCase;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use RuntimeException;

final class ManagersCheckerTest extends AbstractApplicationTestCase
{
    #[DoesNotPerformAssertions]
    public function testCheckSucceedsWhenAllManagersAreOpen(): void
    {
        self::getService(ManagersChecker::class)->check();
    }

    public function testCheckThrowsWhenManagerIsClosed(): void
    {
        $sut = self::getService(ManagersChecker::class);
        /** @var \Doctrine\ORM\EntityManagerInterface $entityManager */
        $entityManager = self::getService(ManagerRegistry::class)->getManager('secondary');
        $entityManager->close();

        $this->expectExceptionObject(
            new RuntimeException('Entity manager "secondary" is closed, application state is compromised.')
        );

        $sut->check();
    }
}
