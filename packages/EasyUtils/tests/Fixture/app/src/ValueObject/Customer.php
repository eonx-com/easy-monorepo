<?php
declare(strict_types=1);

namespace EonX\EasyUtils\Tests\Fixture\App\ValueObject;

final class Customer
{
    public function __construct(
        public string $name,
        public string $password,
    ) {}
}
