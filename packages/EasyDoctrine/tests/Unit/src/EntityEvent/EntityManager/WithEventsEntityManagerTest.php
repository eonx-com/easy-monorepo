<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\EntityEvent\EntityManager;

use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use EonX\EasyDoctrine\EntityEvent\Event\EntityCreatedEvent;
use EonX\EasyDoctrine\EntityEvent\Event\WrapInTransactionExceptionEvent;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use EonX\EasyErrorHandler\Common\ErrorHandler\TraceableErrorHandler;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class WithEventsEntityManagerTest extends AbstractUnitTestCase
{
    /**
     * @see testWrapInTransactionClosesEntityManagerOnDoctrineException
     */
    public static function provideDoctrineExceptionData(): iterable
    {
        yield 'DBAL exception' => [
            'callback' => static fn(EntityManagerInterface $entityManager): int|string => $entityManager
                ->getConnection()
                ->executeStatement('DELETE FROM some_missing_table'),
            'expectedException' => TableNotFoundException::class,
            'expectedPreviousException' => DriverException::class,
        ];

        yield 'ORM exception' => [
            'callback' => static fn(): never => throw OptimisticLockException::lockFailed(new Category()),
            'expectedException' => OptimisticLockException::class,
            'expectedPreviousException' => null,
        ];
    }

    public function testCommitDispatchesEventsOnlyAfterOutermostTransaction(): void
    {
        self::bootKernel(['environment' => 'category']);
        self::initDatabase();
        $entityManager = self::getEntityManager();
        $category = new Category()
            ->setName('some-name');

        $entityManager->beginTransaction();
        $entityManager->beginTransaction();
        $entityManager->persist($category);
        $entityManager->flush();
        $entityManager->commit();
        $eventsBeforeOutermostCommit = self::getDispatchedEvents();
        $entityManager->commit();

        self::assertSame([], $eventsBeforeOutermostCommit);
        $events = self::getDispatchedEvents();
        self::assertCount(2, $events);
        self::assertInstanceOf(EntityCreatedEvent::class, $events[0]);
        self::assertSame($category, $events[0]->getEntity());
        self::assertSame($events[0], $events[1]);
    }

    public function testRollbackClearsEventsOfTransaction(): void
    {
        self::bootKernel(['environment' => 'category']);
        self::initDatabase();
        $entityManager = self::getEntityManager();

        $entityManager->beginTransaction();
        $entityManager->persist(new Category()->setName('some-name'));
        $entityManager->flush();
        $entityManager->rollback();
        $entityManager->beginTransaction();
        $entityManager->commit();

        self::assertSame([], self::getDispatchedEvents());
        self::assertEntityCount(Category::class, 0);
    }

    public function testRollbackSucceedsWithoutTransaction(): void
    {
        self::bootKernel();
        $entityManager = self::getEntityManager();

        $entityManager->rollback();

        self::assertFalse($entityManager->getConnection()->isTransactionActive());
    }

    /**
     * @param class-string<\Throwable> $expectedException
     * @param class-string<\Throwable>|null $expectedPreviousException
     */
    #[DataProvider('provideDoctrineExceptionData')]
    public function testWrapInTransactionClosesEntityManagerOnDoctrineException(
        callable $callback,
        string $expectedException,
        ?string $expectedPreviousException,
    ): void {
        self::bootKernel();
        self::initDatabase();
        $entityManager = self::getEntityManager();

        $this->safeCall(static function () use ($entityManager, $callback): void {
            $entityManager->wrapInTransaction($callback);
        });

        $this->assertThrownException($expectedException, previousException: $expectedPreviousException);
        self::assertFalse($entityManager->isOpen());
        self::assertFalse($entityManager->getConnection()->isTransactionActive());
    }

    public function testWrapInTransactionDoesNotReportExceptionWhenErrorHandlerIntegrationIsDisabled(): void
    {
        self::bootKernel(['environment' => 'easy_error_handler_disabled']);

        $this->safeCall(static function (): void {
            self::getEntityManager()->wrapInTransaction(
                static fn(): never => throw new RuntimeException('some-message')
            );
        });

        $this->assertThrownException(RuntimeException::class, expectedMessage: 'some-message');
        self::assertSame([], self::getService(TraceableErrorHandler::class)->getReportedErrors());
    }

    public function testWrapInTransactionKeepsEntityManagerOpenOnOtherException(): void
    {
        self::bootKernel();
        self::initDatabase();
        $entityManager = self::getEntityManager();
        $exception = new RuntimeException('some-message');

        $this->safeCall(static function () use ($entityManager, $exception): void {
            $entityManager->wrapInTransaction(static function () use ($entityManager, $exception): never {
                $entityManager->persist(new Category()->setName('some-name'));
                $entityManager->flush();

                throw $exception;
            });
        });

        $this->assertThrownException(RuntimeException::class);
        self::assertSame($exception, $this->thrownException);
        self::assertTrue($entityManager->isOpen());
        self::assertFalse($entityManager->getConnection()->isTransactionActive());
        self::assertEntityCount(Category::class, 0);
    }

    public function testWrapInTransactionReportsException(): void
    {
        self::bootKernel();
        $exception = new RuntimeException('some-message');

        $this->safeCall(static function () use ($exception): void {
            self::getEntityManager()->wrapInTransaction(static fn(): never => throw $exception);
        });

        $this->assertThrownException(RuntimeException::class);
        $events = self::getDispatchedEvents();
        self::assertCount(1, $events);
        self::assertInstanceOf(WrapInTransactionExceptionEvent::class, $events[0]);
        self::assertSame($exception, $events[0]->getThrowable());
        self::assertSame([$exception], self::getService(TraceableErrorHandler::class)->getReportedErrors());
    }

    public function testWrapInTransactionReturnsCallbackResultAndFlushes(): void
    {
        self::bootKernel();
        self::initDatabase();
        $entityManager = self::getEntityManager();

        $result = $entityManager->wrapInTransaction(
            static function (EntityManagerInterface $callbackEntityManager): string {
                $callbackEntityManager->persist(new Category()->setName('some-name'));

                return 'some-result';
            }
        );

        self::assertSame('some-result', $result);
        self::assertEntityExists(Category::class, ['name' => 'some-name']);
    }
}
