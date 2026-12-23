<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\EntityEvent\Dispatcher;

use EonX\EasyDoctrine\EntityEvent\Dispatcher\DeferredEntityEventDispatcherInterface;
use EonX\EasyDoctrine\EntityEvent\Event\EntityDeletedEvent;
use EonX\EasyDoctrine\EntityEvent\Event\EntityUpdatedEvent;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Offer;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Product;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Tag;
use EonX\EasyDoctrine\Tests\Fixture\App\ValueObject\Price;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;

final class DeferredEntityEventDispatcherTest extends AbstractUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::bootKernel(['environment' => 'product']);
        self::initDatabase();
    }

    public function testClearWithNestingLevelForgetsUpdateOfEntityThatIsDeletedLater(): void
    {
        $entityManager = self::getEntityManager();
        $firstProduct = self::createProduct('some-name');
        $secondProduct = self::createProduct('some-other-name');
        $eventCount = \count(self::getDispatchedEvents());

        $entityManager->beginTransaction();
        $entityManager->beginTransaction();
        $firstProduct->setName('some-new-name');
        $secondProduct->setName('some-other-new-name');
        $entityManager->flush();
        $entityManager->rollback();
        $entityManager->remove($firstProduct);
        $entityManager->remove($secondProduct);
        $entityManager->flush();
        $entityManager->commit();

        $events = \array_slice(self::getDispatchedEvents(), $eventCount);
        self::assertCount(4, $events);
        self::assertInstanceOf(EntityDeletedEvent::class, $events[0]);
        self::assertInstanceOf(EntityDeletedEvent::class, $events[2]);
    }

    public function testClearWithNestingLevelKeepsCollectionUpdateOfLowerLevel(): void
    {
        $entityManager = self::getEntityManager();
        $changedProduct = self::createProduct('some-name');
        $rolledBackProduct = self::createProduct('some-other-name');
        $eventCount = \count(self::getDispatchedEvents());

        $entityManager->beginTransaction();
        $changedProduct->addTag(new Tag()->setName('some-tag'));
        $entityManager->flush();
        $entityManager->beginTransaction();
        $rolledBackProduct->addTag(new Tag()->setName('some-other-tag'));
        $entityManager->flush();
        $entityManager->rollback();
        $entityManager->commit();

        $events = \array_slice(self::getDispatchedEvents(), $eventCount);
        self::assertCount(2, $events);
        self::assertInstanceOf(EntityUpdatedEvent::class, $events[0]);
        self::assertSame($changedProduct, $events[0]->getEntity());
        self::assertSame(['tags' => [[], [1]]], $events[0]->getChangeSet());
    }

    public function testClearWithNestingLevelRemovesEntitiesOfThisLevel(): void
    {
        $entityManager = self::getEntityManager();
        $changedProduct = self::createProduct('some-name');
        $rolledBackProduct = self::createProduct('some-other-name');
        $eventCount = \count(self::getDispatchedEvents());

        $entityManager->beginTransaction();
        $changedProduct->setName('some-new-name');
        $entityManager->flush();
        $entityManager->beginTransaction();
        $rolledBackProduct->setName('some-other-new-name');
        $entityManager->persist(self::makeProduct('some-rolled-back-name'));
        $entityManager->flush();
        $entityManager->rollback();
        $entityManager->commit();

        $events = \array_slice(self::getDispatchedEvents(), $eventCount);
        self::assertCount(2, $events);
        self::assertInstanceOf(EntityUpdatedEvent::class, $events[0]);
        self::assertSame($changedProduct, $events[0]->getEntity());
        self::assertSame(['name' => ['some-name', 'some-new-name']], $events[0]->getChangeSet());
    }

    public function testClearWithNestingLevelRemovesEventsOfHigherLevels(): void
    {
        $entityManager = self::getEntityManager();
        $changedProduct = self::createProduct('some-name');
        $productWithTag = self::createProduct('some-other-name');
        $eventCount = \count(self::getDispatchedEvents());

        $entityManager->beginTransaction();
        $entityManager->beginTransaction();
        $changedProduct->setName('some-new-name');
        $productWithTag->addTag(new Tag()->setName('some-tag'));
        $entityManager->flush();
        $entityManager->commit();
        $entityManager->rollback();
        $entityManager->beginTransaction();
        $entityManager->commit();

        self::assertCount($eventCount, self::getDispatchedEvents());
    }

    public function testDisableIgnoresCollectionUpdateAndDelete(): void
    {
        $entityManager = self::getEntityManager();
        $changedProduct = self::createProduct('some-name');
        $deletedProduct = self::createProduct('some-other-name');
        $eventCount = \count(self::getDispatchedEvents());
        $dispatcher = self::getService(DeferredEntityEventDispatcherInterface::class);

        $dispatcher->disable();
        $changedProduct->addTag(new Tag()->setName('some-tag'));
        $entityManager->remove($deletedProduct);
        $entityManager->flush();
        $dispatcher->enable();
        $entityManager->flush();

        self::assertCount($eventCount, self::getDispatchedEvents());
        self::assertEntityCount(Product::class, 1);
        self::assertEntityCount(Tag::class, 1);
    }

    public function testDispatchMergesCollectionUpdatesOfSeveralEntities(): void
    {
        $entityManager = self::getEntityManager();
        $firstProduct = self::createProduct('some-name');
        $secondProduct = self::createProduct('some-other-name');
        $eventCount = \count(self::getDispatchedEvents());

        $firstProduct->addTag(new Tag()->setName('some-tag'));
        $firstProduct->addTag(new Tag()->setName('some-second-tag'));
        $firstProduct->addOffer(new Offer()->setName('some-offer'));
        $secondProduct->addTag(new Tag()->setName('some-other-tag'));
        $entityManager->flush();

        $events = \array_slice(self::getDispatchedEvents(), $eventCount);
        self::assertCount(4, $events);
        self::assertInstanceOf(EntityUpdatedEvent::class, $events[0]);
        self::assertSame($firstProduct, $events[0]->getEntity());
        self::assertEquals(
            [
                'offers' => [[], [1]],
                'tags' => [[], [1, 2]],
            ],
            $events[0]->getChangeSet()
        );
        self::assertInstanceOf(EntityUpdatedEvent::class, $events[2]);
        self::assertSame($secondProduct, $events[2]->getEntity());
        self::assertSame(['tags' => [[], [3]]], $events[2]->getChangeSet());
    }

    private static function createProduct(string $name): Product
    {
        $product = self::makeProduct($name);
        $entityManager = self::getEntityManager();
        $entityManager->persist($product);
        $entityManager->flush();

        return $product;
    }

    private static function makeProduct(string $name): Product
    {
        return new Product()
            ->setName($name)
            ->setPrice(new Price('1000', 'USD'));
    }
}
