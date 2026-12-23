<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\Listener;

use EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityCreatedEventListener;
use EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityDeletedEventListener;
use EonX\EasyDoctrine\EntityEvent\Attribute\AsEntityUpdatedEventListener;
use EonX\EasyDoctrine\EntityEvent\Event\AbstractEntityEvent;
use EonX\EasyDoctrine\EntityEvent\Event\EntityCreatedEvent;
use EonX\EasyDoctrine\EntityEvent\Event\EntityDeletedEvent;
use EonX\EasyDoctrine\EntityEvent\Event\EntityUpdatedEvent;
use EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category;

#[AsEntityDeletedEventListener(Category::class, method: 'onCategoryDeleted')]
final class CategoryListener
{
    /**
     * @var array<array{listener: string, event: \EonX\EasyDoctrine\EntityEvent\Event\AbstractEntityEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category>}>
     */
    private array $calls = [];

    /**
     * @return array<array{listener: string, event: \EonX\EasyDoctrine\EntityEvent\Event\AbstractEntityEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category>}>
     */
    public function getCalls(): array
    {
        return $this->calls;
    }

    /**
     * @param \EonX\EasyDoctrine\EntityEvent\Event\EntityCreatedEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category> $event
     */
    #[AsEntityCreatedEventListener(Category::class)]
    public function onCategoryCreated(EntityCreatedEvent $event): void
    {
        $this->addCall(__FUNCTION__, $event);
    }

    /**
     * @param \EonX\EasyDoctrine\EntityEvent\Event\EntityCreatedEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category> $event
     */
    #[AsEntityCreatedEventListener(Category::class, priority: 10)]
    public function onCategoryCreatedWithPriority(EntityCreatedEvent $event): void
    {
        $this->addCall(__FUNCTION__, $event);
    }

    /**
     * @param \EonX\EasyDoctrine\EntityEvent\Event\EntityDeletedEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category> $event
     */
    public function onCategoryDeleted(EntityDeletedEvent $event): void
    {
        $this->addCall(__FUNCTION__, $event);
    }

    /**
     * @param \EonX\EasyDoctrine\EntityEvent\Event\EntityUpdatedEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category> $event
     */
    #[AsEntityUpdatedEventListener(Category::class)]
    public function onCategoryUpdated(EntityUpdatedEvent $event): void
    {
        $this->addCall(__FUNCTION__, $event);
    }

    /**
     * @param \EonX\EasyDoctrine\EntityEvent\Event\AbstractEntityEvent<\EonX\EasyDoctrine\Tests\Fixture\App\Entity\Category> $event
     */
    private function addCall(string $listener, AbstractEntityEvent $event): void
    {
        $this->calls[] = [
            'listener' => $listener,
            'event' => $event,
        ];
    }
}
