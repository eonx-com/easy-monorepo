<?php
declare(strict_types=1);

namespace EonX\EasyDecision\Tests\Fixture\App\Message;

final readonly class SomeMessage
{
    public function __construct(
        private string $decisionName,
    ) {}

    public function getDecisionName(): string
    {
        return $this->decisionName;
    }
}
