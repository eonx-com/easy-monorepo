<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Application;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class ThrowableCollectingApplication extends Application
{
    /**
     * @var string[]
     */
    private array $throwableMessages = [];

    /**
     * @return string[]
     */
    public function getThrowableMessages(): array
    {
        return $this->throwableMessages;
    }

    public function renderThrowable(Throwable $e, OutputInterface $output): void
    {
        $this->throwableMessages[] = $e->getMessage();
    }
}
