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
use EonX\EasyAsync\Tests\Stub\Exception\StringCodeExceptionStub;
use EonX\EasyAsync\Tests\Stub\Registry\ManagerRegistryStub;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyTest\Common\Trait\PrivatePropertyAccessTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;

final class ManagersSanityCheckerTest extends AbstractUnitTestCase
{
    use PrivatePropertyAccessTrait;

    /**
     * @see testEntityManagerConnectionNotOk
     */
    public static function provideConnectionFailureData(): iterable
    {
        yield 'Integer code' => [
            'throwable' => new RuntimeException('Some failure', 42),
            'expectedCode' => 42,
        ];

        yield 'String code' => [
            'throwable' => new StringCodeExceptionStub('Some failure'),
            'expectedCode' => 0,
        ];
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testCheckSanityChecksManagersAfterSupportedAndUnsupportedOnes(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $registry = self::getService(ManagerRegistry::class);
        /** @var \Doctrine\ORM\EntityManagerInterface $closedManager */
        $closedManager = $registry->getManager('other');
        $closedManager->close();
        $sut = new ManagersSanityChecker(new ManagerRegistryStub([
            'some-unsupported-manager' => new ObjectManagerDecoratorStub($closedManager),
            'some-open-manager' => $registry->getManager('default'),
            'some-closed-manager' => $closedManager,
        ]));
        $this->expectException(DoctrineManagerClosedException::class);
        $this->expectExceptionMessage('Manager "some-closed-manager" closed');

        $sut->checkSanity();
    }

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

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/services_unsupported_manager.php
     */
    public function testCheckSanityLogsWarningForUnsupportedManager(): void
    {
        self::bootKernel(['environment' => 'unsupported_manager']);
        $sut = self::getService(ManagersSanityChecker::class);

        $sut->checkSanity();

        $expectedMessage = \sprintf(
            'Type "%s" for manager "some-manager" not supported by sanity checker',
            ObjectManagerDecoratorStub::class
        );
        self::assertSame([$expectedMessage], self::getAsyncLogMessages());
        self::assertLoggerHasWarning($expectedMessage);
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

    #[DataProvider('provideConnectionFailureData')]
    public function testEntityManagerConnectionNotOk(Throwable $throwable, int $expectedCode): void
    {
        $connection = self::getEntityManager()->getConnection();
        self::setPrivatePropertyValue($connection, '_conn', new BrokenConnection($throwable));
        $sut = self::getService(ManagersSanityChecker::class);

        $exception = null;

        try {
            $sut->checkSanity();
        } catch (DoctrineConnectionNotOkException $exception) {
        }

        self::assertSame('Connection for manager "default" not ok: Some failure', $exception?->getMessage());
        self::assertSame($expectedCode, $exception->getCode());
        self::assertSame($throwable, $exception->getPrevious());
    }
}
