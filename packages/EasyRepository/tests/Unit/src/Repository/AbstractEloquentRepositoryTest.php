<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use EonX\EasyRepository\Repository\DatabaseRepositoryInterface;
use EonX\EasyRepository\Tests\Stub\Model\ItemModel;
use EonX\EasyRepository\Tests\Stub\Repository\EloquentItemRepositoryStub;
use EonX\EasyRepository\Tests\Unit\Laravel\AbstractLaravelTestCase;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class AbstractEloquentRepositoryTest extends AbstractLaravelTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->getConnection()
            ->getSchemaBuilder()
            ->create('items', static function (Blueprint $table): void {
                $table->integer('id', true);
                $table->string('title');
            });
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

    public function testAllReturnsListOfStoredModels(): void
    {
        $repository = $this->getRepository();
        $repository->save([new ItemModel(['title' => 'title-1']), new ItemModel(['title' => 'title-2'])]);

        $models = $repository->all();

        self::assertSame([0, 1], \array_keys($models));
        self::assertContainsOnlyInstancesOf(ItemModel::class, $models);
        self::assertSame(['title-1', 'title-2'], \array_column($models, 'title'));
    }

    public function testCommitStoresChanges(): void
    {
        $repository = $this->getRepository();

        $repository->beginTransaction();
        $repository->save(new ItemModel(['title' => 'title']));
        $repository->commit();

        self::assertSame(0, $this->getConnection()->transactionLevel());
        self::assertSame(['title'], $this->fetchTitles());
    }

    public function testDeleteRemovesOneOrManyModels(): void
    {
        $repository = $this->getRepository();
        $model1 = new ItemModel(['title' => 'title-1']);
        $model2 = new ItemModel(['title' => 'title-2']);
        $model3 = new ItemModel(['title' => 'title-3']);
        $repository->save([$model1, $model2, $model3, new ItemModel(['title' => 'title-4'])]);

        $repository->delete($model1);
        $repository->delete([$model2, $model3]);

        self::assertSame(['title-4'], $this->fetchTitles());
    }

    public function testFindReturnsStoredModel(): void
    {
        $repository = $this->getRepository();
        $model = new ItemModel(['title' => 'title']);
        $repository->save($model);
        /** @var int $identifier */
        $identifier = $model->getKey();

        $foundModel = $repository->find($identifier);

        self::assertInstanceOf(ItemModel::class, $foundModel);
        self::assertTrue($model->is($foundModel));
        self::assertNull($repository->find(999));
    }

    public function testFlushDoesNotChangeStoredModels(): void
    {
        $repository = $this->getRepository();
        $model = new ItemModel(['title' => 'title']);
        $repository->save($model);
        $model->setAttribute('title', 'new-title');

        $repository->flush();

        self::assertSame(['title'], $this->fetchTitles());
        self::assertTrue($model->isDirty());
    }

    public function testRollbackDiscardsChanges(): void
    {
        $repository = $this->getRepository();

        $repository->beginTransaction();
        $repository->save(new ItemModel(['title' => 'title']));
        $repository->rollback();

        self::assertSame(0, $this->getConnection()->transactionLevel());
        self::assertSame([], $this->fetchTitles());
    }

    #[DataProvider('provideTransactionalReturnData')]
    public function testTransactionalCommitsAndReturnsValue(mixed $closureReturn, mixed $expectedReturn): void
    {
        $repository = $this->getRepository();

        $return = $repository->transactional(static function () use ($repository, $closureReturn): mixed {
            $repository->save(new ItemModel(['title' => 'title']));

            return $closureReturn;
        });

        self::assertSame($expectedReturn, $return);
        self::assertSame(0, $this->getConnection()->transactionLevel());
        self::assertSame(['title'], $this->fetchTitles());
    }

    public function testTransactionalRollsBackAndRethrowsException(): void
    {
        $repository = $this->getRepository();
        $expectedException = new RuntimeException('Application error');
        $thrownException = null;

        try {
            $repository->transactional(static function () use ($repository, $expectedException): never {
                $repository->save(new ItemModel(['title' => 'title']));

                throw $expectedException;
            });
        } catch (RuntimeException $exception) {
            $thrownException = $exception;
        }

        self::assertSame($expectedException, $thrownException);
        self::assertSame(0, $this->getConnection()->transactionLevel());
        self::assertSame([], $this->fetchTitles());
    }

    /**
     * @return string[]
     */
    private function fetchTitles(): array
    {
        /** @var string[] $titles */
        $titles = $this->getConnection()
            ->table('items')
            ->orderBy('id')
            ->pluck('title')
            ->all();

        return $titles;
    }

    private function getConnection(): Connection
    {
        /** @var \Illuminate\Database\Connection $connection */
        $connection = $this->getItemApplication()
            ->get('db.connection');

        return $connection;
    }

    private function getItemApplication(): Application
    {
        return $this->getApplication([
            DatabaseRepositoryInterface::class => EloquentItemRepositoryStub::class,
        ]);
    }

    private function getRepository(): DatabaseRepositoryInterface
    {
        /** @var \EonX\EasyRepository\Repository\DatabaseRepositoryInterface $repository */
        $repository = $this->getItemApplication()
            ->get(DatabaseRepositoryInterface::class);

        return $repository;
    }
}
