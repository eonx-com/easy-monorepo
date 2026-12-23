<?php
declare(strict_types=1);

namespace EonX\EasyBatch\Tests\Fixture\App\Message;

final readonly class SomeMessage
{
    public function __construct(
        private string $value,
        private int $failuresCount = 0,
    ) {}

    public function getFailuresCount(): int
    {
        return $this->failuresCount;
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
