<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Bundle;

use ApiPlatform\Doctrine\Orm\Util\QueryNameGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource\Product;
use EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource\Warehouse;
use Monolog\Level;

/**
 * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/advanced_search_filter_services
 */
final class AdvancedSearchFilterServiceTest extends AbstractApplicationTestCase
{
    protected function setUp(): void
    {
        self::setUpClient(['environment' => 'advanced_search_filter_services']);
    }

    public function testItLogsInvalidFilterWithApplicationLogger(): void
    {
        $this->applyFilter(['external_id' => 'some-invalid-uuid']);

        /** @var \Monolog\Handler\TestHandler $handler */
        $handler = self::getService('monolog.handler.main');
        self::assertTrue($handler->hasRecordThatContains('Invalid filter ignored', Level::Notice));
    }

    public function testItReadsIdentifierWithApplicationPropertyAccessor(): void
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $entityManager->persist(new Warehouse('some-warehouse'));
        $entityManager->flush();

        $queryBuilder = $this->applyFilter(['warehouse' => '/warehouses/some-warehouse']);

        self::assertSame('some-warehouse', $queryBuilder->getParameter('warehouse_p1')?->getValue());
    }

    public function testItUsesApplicationNameConverter(): void
    {
        $queryBuilder = $this->applyFilter(['replaced_product_id' => '123']);

        self::assertSame('123', $queryBuilder->getParameter('replacedProductId_p1')?->getValue());
    }

    private function applyFilter(array $filters): QueryBuilder
    {
        /** @var \EonX\EasyApiPlatform\Common\Filter\AdvancedSearchFilter $filter */
        $filter = self::getService('app.advanced_search_filter.product');
        $queryBuilder = self::getService(EntityManagerInterface::class)
            ->getRepository(Product::class)
            ->createQueryBuilder('product');

        $filter->apply($queryBuilder, new QueryNameGenerator(), Product::class, null, ['filters' => $filters]);

        return $queryBuilder;
    }
}
