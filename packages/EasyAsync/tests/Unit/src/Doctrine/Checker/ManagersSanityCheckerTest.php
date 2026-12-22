<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Doctrine\Checker;

use Doctrine\DBAL\Connections\PrimaryReadReplicaConnection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Checker\ManagersSanityChecker;
use EonX\EasyAsync\Doctrine\Exception\DoctrineConnectionNotOkException;
use EonX\EasyAsync\Doctrine\Exception\DoctrineManagerClosedException;
use EonX\EasyAsync\Tests\Stub\Connection\BrokenConnection;
use EonX\EasyAsync\Tests\Stub\Decorator\ObjectManagerDecoratorStub;
use EonX\EasyAsync\Tests\Stub\Registry\ManagerRegistryStub;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

final class ManagersSanityCheckerTest extends AbstractUnitTestCase
{
    use PrivatePropertyAccessTrait;

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testCheckSanityChecksOnlyGivenManagers(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        /** @var \Doctrine\ORM\EntityManagerInterface $defaultManager */
        $defaultManager = self::getService(ManagerRegistry::class)->getManager('default');
        $defaultManager->close();
        /** @var \Doctrine\ORM\EntityManagerInterface $otherManager */
        $otherManager = self::getService(ManagerRegistry::class)->getManager('other');
        $otherManager->close();
        $sut = self::getService(ManagersSanityChecker::class);
        $this->expectException(DoctrineManagerClosedException::class);
        $this->expectExceptionMessage('Manager "other" closed');

        $sut->checkSanity(['other']);
    }

    public function testCheckSanityDoesNotOpenConnection(): void
    {
        $connection = self::getEntityManager()->getConnection();
        $sut = self::getService(ManagersSanityChecker::class);

        $sut->checkSanity();

        self::assertFalse($connection->isConnected());
    }

    public function testCheckSanityLogsWarningForUnsupportedManager(): void
    {
        $logHandler = new TestHandler();
        $registry = new ManagerRegistryStub([
            'some-manager' => new ObjectManagerDecoratorStub(self::getEntityManager()),
        ]);
        $sut = new ManagersSanityChecker($registry, new Logger('some-channel', [$logHandler]));

        $sut->checkSanity();

        self::assertCount(1, $logHandler->getRecords());
        self::assertTrue($logHandler->hasWarning(\sprintf(
            'Type "%s" for manager "some-manager" not supported by sanity checker',
            ObjectManagerDecoratorStub::class
        )));
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/read_replica
     */
    public function testCheckSanityReconnectsToReplica(): void
    {
        self::bootKernel(['environment' => 'read_replica']);
        $connection = self::getEntityManager()->getConnection();
        self::assertInstanceOf(PrimaryReadReplicaConnection::class, $connection);
        $connection->ensureConnectedToPrimary();
        $sut = self::getService(ManagersSanityChecker::class);

        $sut->checkSanity();

        self::assertFalse($connection->isConnectedToPrimary());
        self::assertTrue($connection->isConnected());
    }

    public function testEntityManagerClosed(): void
    {
        self::getService(EntityManagerInterface::class)->close();
        $sut = self::getService(ManagersSanityChecker::class);
        $this->expectException(DoctrineManagerClosedException::class);
        $this->expectExceptionMessage('Manager "default" closed');

        $sut->checkSanity();
    }

    public function testEntityManagerConnectionNotOk(): void
    {
        $connection = self::getService(EntityManagerInterface::class)->getConnection();
        self::setPrivatePropertyValue($connection, '_conn', new BrokenConnection());
        $sut = self::getService(ManagersSanityChecker::class);
        $this->expectException(DoctrineConnectionNotOkException::class);
        $this->expectExceptionMessage('Connection for manager "default" not ok: Dummy');

        $sut->checkSanity();
    }
}
