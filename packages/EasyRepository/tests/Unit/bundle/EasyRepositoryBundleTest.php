<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Bundle;

use EonX\EasyRepository\Exception\EasyPaginationNotInstalledException;
use EonX\EasyRepository\Tests\Stub\Repository\OptimizedDoctrineOrmItemRepositoryStub;
use EonX\EasyRepository\Tests\Stub\Repository\OptimizedDoctrineOrmProductRepositoryStub;
use EonX\EasyRepository\Tests\Stub\Repository\PaginatedDoctrineOrmItemRepositoryStub;
use EonX\EasyRepository\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class EasyRepositoryBundleTest extends AbstractUnitTestCase
{
    /**
     * @see testPaginatedRepositoryUsesConfiguredPagination
     */
    public static function providePaginatedRepositoryClasses(): iterable
    {
        yield 'pagination set by the compiler pass' => [OptimizedDoctrineOrmItemRepositoryStub::class];

        yield 'pagination set by the constructor' => [PaginatedDoctrineOrmItemRepositoryStub::class];

        yield 'pagination set by the compiler pass after a repository without the setter' => [
            OptimizedDoctrineOrmProductRepositoryStub::class,
        ];
    }

    public function testPaginatedRepositoryHasNoPaginationWithoutEasyPaginationBundle(): void
    {
        self::bootKernel(['environment' => 'test_without_pagination']);
        $repository = self::getService(OptimizedDoctrineOrmItemRepositoryStub::class);

        $this->expectException(EasyPaginationNotInstalledException::class);
        $this->expectExceptionMessage(
            'To use pagination within your repository, you must install the eonx-com/easy-pagination package'
        );

        $repository->paginate();
    }

    /**
     * @param class-string<\EonX\EasyRepository\Repository\PaginatedObjectRepositoryInterface> $repositoryClass
     */
    #[DataProvider('providePaginatedRepositoryClasses')]
    public function testPaginatedRepositoryUsesConfiguredPagination(string $repositoryClass): void
    {
        $repository = self::getService($repositoryClass);

        $paginator = $repository->paginate();

        self::assertSame(1, $paginator->getCurrentPage());
        self::assertSame(2, $paginator->getItemsPerPage());
    }
}
