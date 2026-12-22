<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use Closure;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\QueryException;
use EonX\EasyRepository\Tests\Stub\Entity\Item;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;

abstract class AbstractDoctrineOrmRepositoryTestCase extends AbstractDoctrineOrmTestCase
{
    /**
     * @see testCreateQueryBuilderUsesAliasAndIndexBy
     */
    public static function provideCreateQueryBuilderData(): iterable
    {
        yield 'default alias' => [
            'arguments' => [],
            'expectedDql' => 'SELECT i FROM ' . Item::class . ' i',
        ];

        yield 'custom alias' => [
            'arguments' => ['item'],
            'expectedDql' => 'SELECT item FROM ' . Item::class . ' item',
        ];

        yield 'index by' => [
            'arguments' => [null, 'i.title'],
            'expectedDql' => 'SELECT i FROM ' . Item::class . ' i INDEX BY i.title',
        ];
    }

    /**
     * @see testTransactionalRollsBackAndRethrowsException
     */
    public static function provideTransactionalExceptionData(): iterable
    {
        yield 'application exception keeps the manager open' => [
            'fail' => static fn(): never => throw new RuntimeException('Application error'),
            'expectedException' => RuntimeException::class,
            'expectedIsManagerOpen' => true,
        ];

        yield 'DBAL exception closes the manager' => [
            'fail' => static fn(EntityManagerInterface $manager): int|string => $manager->getConnection()
                ->executeStatement('DELETE FROM missing_table'),
            'expectedException' => TableNotFoundException::class,
            'expectedIsManagerOpen' => false,
        ];

        yield 'ORM exception closes the manager' => [
            'fail' => static fn(EntityManagerInterface $manager): mixed => $manager
                ->createQuery('SELECT missing FROM Missing missing')
                ->getResult(),
            'expectedException' => QueryException::class,
            'expectedIsManagerOpen' => false,
        ];
    }

    /**
     * @see testTransactionalCommitsAndReturnsValue
     */
    public static function provideTransactionalReturnData(): iterable
    {
        yield 'closure value' => [
            'closureReturn' => 'value',
            'expectedReturn' => 'value',
        ];

        yield 'false is kept' => [
            'closureReturn' => false,
            'expectedReturn' => false,
        ];

        yield 'null becomes true' => [
            'closureReturn' => null,
            'expectedReturn' => true,
        ];
    }

    public function testAllReturnsStoredEntities(): void
    {
        $this->storeItems('title-1', 'title-2');
        self::getEntityManager()->clear();

        /** @var \EonX\EasyRepository\Tests\Stub\Entity\Item[] $items */
        $items = $this->getRepository()
            ->all();

        self::assertSame(
            ['title-1', 'title-2'],
            \array_map(static fn(Item $item): string => $item->getTitle(), $items)
        );
    }

    public function testCommitStoresChanges(): void
    {
        $repository = $this->getRepository();

        $repository->beginTransaction();
        $repository->save(new Item('title'));
        $repository->flush();
        $repository->commit();

        self::assertFalse($this->getConnection()->isTransactionActive());
        self::assertSame(['title'], $this->fetchTitles());
    }

    #[DataProvider('provideCreateQueryBuilderData')]
    public function testCreateQueryBuilderUsesAliasAndIndexBy(array $arguments, string $expectedDql): void
    {
        $repository = $this->getRepository();

        /** @var \Doctrine\ORM\QueryBuilder $queryBuilder */
        $queryBuilder = $this->getMethodAsPublic($repository::class, 'createQueryBuilder')
            ->invoke($repository, ...$arguments);

        self::assertSame($expectedDql, $queryBuilder->getDQL());
    }

    public function testDeleteRemovesOneOrManyEntities(): void
    {
        [$item1, $item2, $item3, $item4] = $this->storeItems('title-1', 'title-2', 'title-3', 'title-4');
        $repository = $this->getRepository();

        $repository->delete($item1);
        $repository->delete([$item2, $item3]);
        $repository->flush();

        self::assertSame([$item4->getTitle()], $this->fetchTitles());
    }

    public function testFindReturnsStoredEntity(): void
    {
        [, $item] = $this->storeItems('title-1', 'title-2');
        self::getEntityManager()->clear();
        $repository = $this->getRepository();

        $foundItem = $repository->find($item->getId());

        self::assertInstanceOf(Item::class, $foundItem);
        self::assertSame($item->getId(), $foundItem->getId());
        self::assertSame('title-2', $foundItem->getTitle());
        self::assertNull($repository->find(999));
    }

    public function testGetClassMetadataReturnsEntityMetadata(): void
    {
        $repository = $this->getRepository();

        /** @var \Doctrine\ORM\Mapping\ClassMetadata<\EonX\EasyRepository\Tests\Stub\Entity\Item> $classMetadata */
        $classMetadata = $this->getMethodAsPublic($repository::class, 'getClassMetadata')
            ->invoke($repository);

        self::assertSame(Item::class, $classMetadata->getName());
        self::assertSame('items', $classMetadata->getTableName());
    }

    public function testRollbackDiscardsChanges(): void
    {
        $repository = $this->getRepository();

        $repository->beginTransaction();
        $repository->save(new Item('title'));
        $repository->flush();
        $repository->rollback();

        self::assertFalse($this->getConnection()->isTransactionActive());
        self::assertSame([], $this->fetchTitles());
    }

    public function testSaveStoresEntitiesOnlyAfterFlush(): void
    {
        $repository = $this->getRepository();

        $repository->save(new Item('title-1'));
        $repository->save([new Item('title-2'), new Item('title-3')]);

        self::assertSame([], $this->fetchTitles());

        $repository->flush();

        self::assertSame(['title-1', 'title-2', 'title-3'], $this->fetchTitles());
    }

    #[DataProvider('provideTransactionalReturnData')]
    public function testTransactionalCommitsAndReturnsValue(mixed $closureReturn, mixed $expectedReturn): void
    {
        $repository = $this->getRepository();

        $return = $repository->transactional(static function () use ($repository, $closureReturn): mixed {
            $repository->save(new Item('title'));
            $repository->flush();

            return $closureReturn;
        });

        self::assertSame($expectedReturn, $return);
        self::assertFalse($this->getConnection()->isTransactionActive());
        self::assertSame(['title'], $this->fetchTitles());
    }

    /**
     * @param class-string<\Throwable> $expectedException
     */
    #[DataProvider('provideTransactionalExceptionData')]
    public function testTransactionalRollsBackAndRethrowsException(
        Closure $fail,
        string $expectedException,
        bool $expectedIsManagerOpen,
    ): void {
        $repository = $this->getRepository();
        $manager = self::getEntityManager();
        $thrownException = null;

        try {
            $repository->transactional(static function () use ($repository, $manager, $fail): void {
                $repository->save(new Item('title'));
                $repository->flush();

                $fail($manager);
            });
        } catch (Throwable $exception) {
            $thrownException = $exception;
        }

        self::assertInstanceOf($expectedException, $thrownException);
        self::assertSame($expectedIsManagerOpen, $manager->isOpen());
        self::assertFalse($this->getConnection()->isTransactionActive());
        self::assertSame([], $this->fetchTitles());
    }

    /**
     * @return string[]
     */
    private function fetchTitles(): array
    {
        /** @var string[] $titles */
        $titles = $this->getConnection()
            ->fetchFirstColumn('SELECT title FROM items ORDER BY id');

        return $titles;
    }

    private function getConnection(): Connection
    {
        return self::getEntityManager()
            ->getConnection();
    }
}
