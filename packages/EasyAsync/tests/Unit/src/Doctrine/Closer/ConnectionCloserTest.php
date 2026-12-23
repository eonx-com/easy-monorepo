<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Doctrine\Closer;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Closer\ConnectionCloser;
use EonX\EasyAsync\Tests\Stub\Decorator\ObjectManagerDecoratorStub;
use EonX\EasyAsync\Tests\Stub\Registry\ManagerRegistryStub;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;

final class ConnectionCloserTest extends AbstractUnitTestCase
{
    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testCloseClosesManagersAfterSupportedAndUnsupportedOnes(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $registry = self::getService(ManagerRegistry::class);
        $defaultConnection = self::getOpenConnection('default');
        $otherConnection = self::getOpenConnection('other');
        $sut = new ConnectionCloser(new ManagerRegistryStub([
            'some-unsupported-manager' => new ObjectManagerDecoratorStub($registry->getManager('default')),
            'some-manager' => $registry->getManager('default'),
            'some-other-manager' => $registry->getManager('other'),
        ]));

        $sut->close();

        self::assertFalse($defaultConnection->isConnected());
        self::assertFalse($otherConnection->isConnected());
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testCloseClosesOnlyGivenManagers(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $defaultConnection = self::getOpenConnection('default');
        $otherConnection = self::getOpenConnection('other');
        $sut = self::getService(ConnectionCloser::class);

        $sut->close(['other']);

        self::assertTrue($defaultConnection->isConnected());
        self::assertFalse($otherConnection->isConnected());
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/services_unsupported_manager.php
     */
    public function testCloseLogsWarningForUnsupportedManager(): void
    {
        self::bootKernel(['environment' => 'unsupported_manager']);
        $sut = self::getService(ConnectionCloser::class);

        $sut->close();

        $expectedMessage = \sprintf(
            'Type "%s" for manager "some-manager" not supported by manager closer',
            ObjectManagerDecoratorStub::class
        );
        self::assertSame([$expectedMessage], self::getAsyncLogMessages());
        self::assertLoggerHasWarning($expectedMessage);
    }

    public function testCloseSuccessful(): void
    {
        $connection = self::getService(EntityManagerInterface::class)->getConnection();
        $connection->getDatabase();
        $sut = self::getService(ConnectionCloser::class);

        $sut->close();

        self::assertFalse($connection->isConnected());
    }
}
