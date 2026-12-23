<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\App\Message;

final readonly class SomeMessage
{
    public function __construct(
        public string $text,
    ) {}
}
