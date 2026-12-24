<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\MessageHandler;

use EonX\EasyServerless\Tests\Fixture\App\Message\SomeMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Throwable;

final class SomeMessageHandler
{
    /**
     * @var string[]
     */
    private array $handledNames = [];

    /**
     * @var array<string, array{first: \Throwable|null, second: \Throwable|null}>
     */
    private array $throwables = [];

    public function failFor(string $name, ?Throwable $first, ?Throwable $second = null): void
    {
        $this->throwables[$name] = [
            'first' => $first,
            'second' => $second,
        ];
    }

    /**
     * @return string[]
     */
    public function getHandledNames(): array
    {
        return $this->handledNames;
    }

    /**
     * @throws \Throwable
     */
    #[AsMessageHandler(priority: 1)]
    public function handleFirst(SomeMessage $message): void
    {
        $this->handledNames[] = $message->getName();

        $throwable = $this->throwables[$message->getName()]['first'] ?? null;

        if ($throwable !== null) {
            throw $throwable;
        }
    }

    /**
     * @throws \Throwable
     */
    #[AsMessageHandler]
    public function handleSecond(SomeMessage $message): void
    {
        $throwable = $this->throwables[$message->getName()]['second'] ?? null;

        if ($throwable !== null) {
            throw $throwable;
        }
    }
}
