<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\DeepCopy\Filter;

use Doctrine\ORM\PersistentCollection;
use EonX\EasyDoctrine\Bundle\Enum\ConfigServiceId;
use EonX\EasyDoctrine\EntityEvent\Copier\ObjectCopierInterface;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Product;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Tag;
use EonX\EasyDoctrine\Tests\Fixture\App\ValueObject\Price;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;

final class DoctrineInitializedCollectionDeepCopyFilterTest extends AbstractUnitTestCase
{
    public function testApplyCopiesItemsOfInitializedCollection(): void
    {
        self::initDatabase();
        $product = self::findProductWithTag();
        $product->getTags()
            ->toArray();

        $result = self::copyProduct($product);

        self::assertCount(1, $result->getTags());
        $tag = $result->getTags()[0];
        self::assertInstanceOf(Tag::class, $tag);
        self::assertSame('some-tag', $tag->getName());
        self::assertNotSame($product->getTags()[0], $tag);
        self::assertSame($result, $tag->getProduct());
    }

    public function testApplyCopiesItemsOfNewEntityCollection(): void
    {
        $product = self::makeProductWithTag();

        $result = self::copyProduct($product);

        self::assertCount(1, $result->getTags());
        self::assertNotSame($product->getTags()[0], $result->getTags()[0]);
        self::assertSame('some-tag', $result->getTags()[0]?->getName());
    }

    public function testApplyDoesNotLoadUninitializedCollection(): void
    {
        self::initDatabase();
        $product = self::findProductWithTag();

        $result = self::copyProduct($product);

        self::assertCount(0, $result->getTags());
        $tags = $product->getTags();
        self::assertInstanceOf(PersistentCollection::class, $tags);
        self::assertFalse($tags->isInitialized());
    }

    private static function copyProduct(Product $product): Product
    {
        $copier = self::getService(ConfigServiceId::DeletedEntityCopier->value);
        self::assertInstanceOf(ObjectCopierInterface::class, $copier);
        $copy = $copier->copy($product);
        self::assertInstanceOf(Product::class, $copy);
        self::assertNotSame($product, $copy);

        return $copy;
    }

    private static function findProductWithTag(): Product
    {
        $entityManager = self::getEntityManager();
        $entityManager->persist(self::makeProductWithTag());
        $entityManager->flush();
        $entityManager->clear();
        $product = $entityManager->getRepository(Product::class)->findOneBy(['name' => 'some-product']);
        self::assertInstanceOf(Product::class, $product);

        return $product;
    }

    private static function makeProductWithTag(): Product
    {
        return new Product()
            ->setName('some-product')
            ->setPrice(new Price('1000', 'USD'))
            ->addTag(new Tag()->setName('some-tag'));
    }
}
