<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Common\Filter;

use ApiPlatform\Metadata\Exception\InvalidArgumentException;
use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource\Product;
use EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource\ProductTranslation;
use EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource\Supplier;
use PHPUnit\Framework\Attributes\DataProvider;

final class AdvancedSearchFilterTest extends AbstractApplicationTestCase
{
    /**
     * @see testItFiltersProducts
     */
    public static function provideFilters(): iterable
    {
        yield 'IRI in identifier' => [
            'query' => 'id=/products/2',
            'expectedNames' => ['Green tea'],
        ];

        yield 'identifiers of association' => [
            'query' => 'supplier[]=first-supplier&supplier[]=second-supplier',
            'expectedNames' => ['Black tea', 'Green tea'],
        ];

        yield 'IRI of association' => [
            'query' => 'supplier=/suppliers/first-supplier',
            'expectedNames' => ['Black tea'],
        ];

        yield 'string identifier of association' => [
            'query' => 'supplier=second-supplier',
            'expectedNames' => ['Green tea'],
        ];

        yield 'several strategies of one property' => [
            'query' => 'name[start]=Black&name[partial]=tea',
            'expectedNames' => ['Black tea'],
        ];
    }

    /**
     * @see testItIgnoresInvalidFilter
     */
    public static function provideInvalidFilters(): iterable
    {
        yield 'IRI of resource with composite identifier' => [
            'query' => 'id=/product-translations/en/1',
        ];

        yield 'IRI in field that is not configured as IRI field' => [
            'query' => 'replacedProductId=/products/1',
        ];

        yield 'invalid UUID' => [
            'query' => 'externalId=some-invalid-uuid',
        ];

        yield 'empty identifier of association' => [
            'query' => 'supplier=',
        ];

        yield 'empty identifier among several identifiers of association' => [
            'query' => 'supplier[]=first-supplier&supplier[]=',
        ];

        yield 'invalid integer among several integers' => [
            'query' => 'replacedProductId[]=1&replacedProductId[]=some-invalid-integer',
        ];
    }

    public function testItFailsWhenStrategyIsUnknown(): void
    {
        self::$client->catchExceptions(false);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('strategy some-unknown-strategy does not exist.');

        self::request('GET', '/products-with-unknown-filter-strategy?name=tea');
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/advanced_search_filter_iri_fields
     */
    public function testItFiltersByIriInConfiguredIriField(): void
    {
        self::setUpClient(['environment' => 'advanced_search_filter_iri_fields']);
        $this->initDatabase();
        $this->createProducts();

        $response = self::request('GET', '/products?replacedProductId=/products/1');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['Coffee'], \array_column(self::getResponseData($response)['items'], 'name'));
    }

    /**
     * @param string[] $expectedNames
     */
    #[DataProvider('provideFilters')]
    public function testItFiltersProducts(string $query, array $expectedNames): void
    {
        $this->initDatabase();
        $this->createProducts();

        $response = self::request('GET', '/products?' . $query);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame($expectedNames, \array_column(self::getResponseData($response)['items'], 'name'));
    }

    #[DataProvider('provideInvalidFilters')]
    public function testItIgnoresInvalidFilter(string $query): void
    {
        $this->initDatabase();
        $this->createProducts();

        $response = self::request('GET', '/products?' . $query);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            ['Black tea', 'Green tea', 'Coffee', 'Black coffee'],
            \array_column(self::getResponseData($response)['items'], 'name')
        );
    }

    private function createProducts(): void
    {
        $entityManager = self::getService(EntityManagerInterface::class);
        $firstSupplier = new Supplier()
            ->setCode('first-supplier');
        $secondSupplier = new Supplier()
            ->setCode('second-supplier');
        $entityManager->persist($firstSupplier);
        $entityManager->persist($secondSupplier);
        $entityManager->persist(new Product()->setName('Black tea')->setSupplier($firstSupplier));
        $entityManager->persist(new Product()->setName('Green tea')->setSupplier($secondSupplier));
        $entityManager->persist(new Product()->setName('Coffee')->setReplacedProductId(1));
        $entityManager->persist(new Product()->setName('Black coffee'));
        $entityManager->persist(new ProductTranslation()->setLocale('en')->setProductId(1));
        $entityManager->flush();
    }
}
