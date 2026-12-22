<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Common\Factory;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use EonX\EasyApiPlatform\Common\Factory\PaginationSchemaFactory;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Fixture\App\OpenApi\ApiResource\Category;
use EonX\EasyApiPlatform\Tests\Fixture\App\OpenApi\Factory\RecordingSchemaFactory;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class PaginationSchemaFactoryTest extends AbstractApplicationTestCase
{
    public function testItBuildsNestedSchemasWithGivenSchemaFactory(): void
    {
        $sut = self::getService(PaginationSchemaFactory::class);
        $recordingSchemaFactory = new RecordingSchemaFactory($sut);

        $sut->setSchemaFactory($recordingSchemaFactory);
        $sut->buildSchema(Basket::class);

        self::assertContains(BasketItem::class, $recordingSchemaFactory->getClassNames());
    }

    public function testItBuildsSchemaWithPaginationOptionsWhenOperationIsNotGiven(): void
    {
        $sut = self::getService(SchemaFactoryInterface::class);

        $schema = $sut->buildSchema(Category::class, forceCollection: true);

        self::assertSame(
            [
                'default' => 25,
                'minimum' => 0,
                'type' => 'integer',
                'maximum' => 50,
            ],
            self::getItemsPerPageSchema($schema)
        );
    }

    /**
     * @see packages/EasyApiPlatform/tests/Fixture/app/config/packages/pagination_without_maximum_items_per_page
     */
    public function testItBuildsSchemaWithoutMaximumItemsPerPage(): void
    {
        self::setUpClient(['environment' => 'pagination_without_maximum_items_per_page']);
        $sut = self::getService(SchemaFactoryInterface::class);

        $schema = $sut->buildSchema(Category::class, forceCollection: true);

        self::assertSame(
            [
                'default' => 25,
                'minimum' => 0,
                'type' => 'integer',
            ],
            self::getItemsPerPageSchema($schema)
        );
    }

    private static function getItemsPerPageSchema(Schema $schema): mixed
    {
        return PropertyAccess::createPropertyAccessor()
            ->getValue($schema, '[properties][pagination][properties][itemsPerPage]');
    }
}
