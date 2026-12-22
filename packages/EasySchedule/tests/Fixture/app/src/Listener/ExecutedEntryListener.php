<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Listener;

use EonX\EasySchedule\Event\CommandExecutedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class ExecutedEntryListener
{
    /**
     * @var \EonX\EasySchedule\Entry\ScheduleEntryInterface[]
     */
    private array $entries = [];

    public function __invoke(CommandExecutedEvent $event): void
    {
        $this->entries[] = $event->getScheduleEntry();
    }

    /**
     * @return \EonX\EasySchedule\Entry\ScheduleEntryInterface[]
     */
    public function getEntries(): array
    {
        return $this->entries;
    }
}
