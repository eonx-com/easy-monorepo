<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Unit\Common\Trait;

use EonX\EasyActivity\Common\Enum\ActivityAction;
use EonX\EasyActivity\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriber;
use EonX\EasyActivity\EasyDoctrine\Subscriber\EasyDoctrineEntityEventsSubscriberInterface;
use EonX\EasyDoctrine\EntityEvent\Event\EntityCreatedEvent;
use EonX\EasyTest\Tests\Fixture\App\Logger\InMemoryActivityLogger;
use EonX\EasyTest\Tests\Unit\AbstractApplicationTestCase;
use stdClass;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

final class ContainerServiceTraitTest extends AbstractApplicationTestCase
{
    public function testEnableActivityLoggingEnablesTheSubscriber(): void
    {
        $subscriber = self::getService(EasyDoctrineEntityEventsSubscriberInterface::class);
        self::assertInstanceOf(EasyDoctrineEntityEventsSubscriber::class, $subscriber);
        $activityLogger = self::getService(InMemoryActivityLogger::class);
        $entity = new stdClass();
        /** @var \EonX\EasyDoctrine\EntityEvent\Event\EntityCreatedEvent<object> $event */
        $event = new EntityCreatedEvent($entity, ['title' => [null, 'some-title']]);
        $subscriber->onCreate($event);
        self::assertSame([], $activityLogger->getEntries());

        self::enableActivityLogging();

        $subscriber->onCreate($event);
        self::assertSame(
            [
                [
                    'action' => ActivityAction::Create,
                    'object' => $entity,
                    'changeSet' => ['title' => [null, 'some-title']],
                ],
            ],
            $activityLogger->getEntries()
        );
    }

    public function testGetEntityManagerReturnsTheManagerOfTheContainer(): void
    {
        self::assertSame(self::getContainer()->get('doctrine.orm.default_entity_manager'), self::getEntityManager());
    }

    public function testGetFakerReturnsTheFakerOfTheContainer(): void
    {
        self::assertSame(self::getContainer()->get('test.faker'), self::getFaker());
    }

    public function testGetServiceFailsWhenTheServiceDoesNotExist(): void
    {
        $this->expectException(ServiceNotFoundException::class);
        $this->expectExceptionMessage('You have requested a non-existent service "some-service"');

        self::getService('some-service');
    }
}
