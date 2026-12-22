<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Middleware;

use EonX\EasyAsync\Tests\Fixture\App\Entity\SomeEntity;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\MessageHandler\SomeMessageHandler;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;

final class DoctrineManagersClearMiddlewareTest extends AbstractUnitTestCase
{
    public function testManagersAreClearedBeforeWorkerHandlesMessage(): void
    {
        self::bootKernel();
        self::getEntityManager()->persist(new SomeEntity());
        self::dispatchMessages(new SomeMessage());

        self::consumeMessages(limit: 1);

        self::assertSame(0, self::getService(SomeMessageHandler::class)->getManagedEntitiesCount());
    }

    public function testManagersAreNotClearedWhenMessageIsDispatched(): void
    {
        self::bootKernel();
        $entity = new SomeEntity();
        self::getEntityManager()->persist($entity);

        self::dispatchMessages(new SomeMessage());

        self::assertTrue(self::getEntityManager()->contains($entity));
    }
}
