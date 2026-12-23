<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\EntityEvent\Attribute;

use EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityCreatedEventListener;
use EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityDeletedEventListener;
use EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityUpdatedEventListener;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Product;
use EonX\EasyDoctrine\Tests\Fixture\App\Listener\CategoryListener;
use EonX\EasyDoctrine\Tests\Fixture\App\ValueObject\Price;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class AsEntityEventListenerTest extends AbstractUnitTestCase
{
    /**
     * @see testConstructPassesArguments
     */
    public static function provideAttributeData(): iterable
    {
        yield 'Created' => [
            'attributeClass' => AsEntityCreatedEventListener::class,
            'expectedEvent' => 'entity.created.' . Category::class,
        ];

        yield 'Deleted' => [
            'attributeClass' => AsEntityDeletedEventListener::class,
            'expectedEvent' => 'entity.deleted.' . Category::class,
        ];

        yield 'Updated' => [
            'attributeClass' => AsEntityUpdatedEventListener::class,
            'expectedEvent' => 'entity.updated.' . Category::class,
        ];
    }

    /**
     * @param class-string<\EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityCreatedEventListener>|class-string<\EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityDeletedEventListener>|class-string<\EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityUpdatedEventListener> $attributeClass
     */
    #[DataProvider('provideAttributeData')]
    public function testConstructPassesArguments(string $attributeClass, string $expectedEvent): void
    {
        $attribute = new $attributeClass(Category::class, 'some-method', 10, 'some-dispatcher');

        self::assertSame($expectedEvent, $attribute->event);
        self::assertSame('some-method', $attribute->method);
        self::assertSame(10, $attribute->priority);
        self::assertSame('some-dispatcher', $attribute->dispatcher);
    }

    public function testListenersReceiveEventsOfTheirEntityClassOnly(): void
    {
        self::bootKernel(['environment' => 'category_product']);
        self::initDatabase();
        $entityManager = self::getEntityManager();
        $category = new Category()
            ->setName('some-name');
        $product = new Product()
            ->setName('some-product')
            ->setPrice(new Price('1000', 'USD'));

        $entityManager->persist($category);
        $entityManager->persist($product);
        $entityManager->flush();
        $category->setName('some-new-name');
        $product->setName('some-new-product');
        $entityManager->flush();
        $entityManager->remove($category);
        $entityManager->remove($product);
        $entityManager->flush();

        $calls = self::getService(CategoryListener::class)->getCalls();
        self::assertSame(
            ['onCategoryCreatedWithPriority', 'onCategoryCreated', 'onCategoryUpdated', 'onCategoryDeleted'],
            \array_column($calls, 'listener')
        );
        self::assertSame($category, $calls[0]['event']->getEntity());
        self::assertSame($category, $calls[2]['event']->getEntity());
        self::assertInstanceOf(Category::class, $calls[3]['event']->getEntity());
    }
}
