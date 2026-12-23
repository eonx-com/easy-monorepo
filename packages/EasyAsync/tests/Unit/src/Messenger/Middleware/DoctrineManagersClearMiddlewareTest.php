<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Messenger\Middleware;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Clearer\ManagersClearer;
use EonX\EasyAsync\Messenger\Middleware\DoctrineManagersClearMiddleware;
use EonX\EasyAsync\Tests\Fixture\App\Entity\SomeEntity;
use EonX\EasyAsync\Tests\Fixture\App\Message\SomeMessage;
use EonX\EasyAsync\Tests\Fixture\App\Middleware\CountManagedEntitiesMiddleware;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Middleware\StackMiddleware;
use Symfony\Component\Messenger\Stamp\ConsumedByWorkerStamp;

final class DoctrineManagersClearMiddlewareTest extends AbstractUnitTestCase
{
    public function testManagersAreClearedBeforeMiddlewareOfOtherBundles(): void
    {
        self::bootKernel();
        self::getEntityManager()->persist(new SomeEntity());
        self::dispatchMessages(new SomeMessage());

        self::consumeMessages(limit: 1);

        self::assertSame(0, self::getService(CountManagedEntitiesMiddleware::class)->getManagedEntitiesCount());
    }

    public function testManagersAreNotClearedWhenMessageIsDispatched(): void
    {
        self::bootKernel();
        $entity = new SomeEntity();
        self::getEntityManager()->persist($entity);

        self::dispatchMessages(new SomeMessage());

        self::assertTrue(self::getEntityManager()->contains($entity));
    }

    /**
     * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
     */
    public function testOnlyGivenManagersAreCleared(): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $registry = self::getService(ManagerRegistry::class);
        $entity = new SomeEntity();
        $registry->getManager('default')
            ->persist($entity);
        $registry->getManager('other')
            ->persist($entity);
        $sut = new DoctrineManagersClearMiddleware(self::getService(ManagersClearer::class), ['other']);

        $sut->handle(new Envelope(new SomeMessage(), [new ConsumedByWorkerStamp()]), new StackMiddleware());

        self::assertTrue($registry->getManager('default')->contains($entity));
        self::assertFalse($registry->getManager('other')->contains($entity));
    }
}
