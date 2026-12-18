<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource;

use ApiPlatform\Metadata\ApiResource;

#[ApiResource(
    operations: [],
    openapi: false,
)]
interface BasketItemInterface
{
    public function getName(): string;

    public function setName(string $name): self;
}
