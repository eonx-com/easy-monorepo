<?php
declare(strict_types=1);

namespace EonX\EasyServerless\Tests\Fixture\App\Message;

final readonly class SomeMessage
{
    public function __construct(
        private string $name,
    ) {}

    public function getName(): string
    {
        return $this->name;
    }
}
