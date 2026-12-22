<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;

#[AsCommand(name: 'app:some-command')]
final class SomeCommand
{
    /**
     * @var string[]
     */
    private array $executedNames = [];

    public function __invoke(#[Option] string $name = 'default'): int
    {
        $this->executedNames[] = $name;

        return Command::SUCCESS;
    }

    /**
     * @return string[]
     */
    public function getExecutedNames(): array
    {
        return $this->executedNames;
    }
}
