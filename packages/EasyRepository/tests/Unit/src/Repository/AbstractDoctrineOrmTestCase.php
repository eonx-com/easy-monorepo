<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\ORM\Tools\SchemaTool;
use EonX\EasyRepository\Repository\DatabaseRepositoryInterface;
use EonX\EasyRepository\Tests\Stub\Entity\Item;
use EonX\EasyRepository\Tests\Stub\Entity\Product;
use EonX\EasyRepository\Tests\Unit\AbstractUnitTestCase;

abstract class AbstractDoctrineOrmTestCase extends AbstractUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = self::getEntityManager();
        $configuration = $entityManager->getConfiguration();

        // @todo Remove the checks when Doctrine ORM < 3.8 and Doctrine DBAL < 4.5 support is dropped
        if (\method_exists($configuration, 'setUseSchemaEditorApi') && \method_exists(Schema::class, 'edit')) {
            $configuration->setUseSchemaEditorApi(true);
        }

        $metaData = $entityManager->getMetadataFactory()
            ->getAllMetadata();
        new SchemaTool($entityManager)
            ->createSchema($metaData);
    }

    /**
     * @return class-string<\EonX\EasyRepository\Repository\DatabaseRepositoryInterface>
     */
    abstract protected static function getRepositoryClass(): string;

    protected function getRepository(): DatabaseRepositoryInterface
    {
        return self::getService(static::getRepositoryClass());
    }

    /**
     * @return \EonX\EasyRepository\Tests\Stub\Entity\Item[]
     */
    protected function storeItems(string ...$titles): array
    {
        $items = \array_map(static fn(string $title): Item => new Item($title), $titles);
        $this->storeEntities($items);

        return $items;
    }

    /**
     * @return \EonX\EasyRepository\Tests\Stub\Entity\Product[]
     */
    protected function storeProducts(string ...$names): array
    {
        $products = \array_map(static fn(string $name): Product => new Product($name), $names);
        $this->storeEntities($products);

        return $products;
    }

    /**
     * @param object[] $entities
     */
    private function storeEntities(array $entities): void
    {
        $entityManager = self::getEntityManager();

        foreach ($entities as $entity) {
            $entityManager->persist($entity);
        }

        $entityManager->flush();
    }
}
