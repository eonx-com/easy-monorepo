<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use Symfony\Component\Serializer\Attribute\Groups;

final readonly class BasketConstructorInput
{
    public function __construct(
        #[Groups(['basket:write'])]
        public string $name,
        #[Groups(['basket:write'])]
        public ?BasketItem $mainItem = null,
    ) {}
}
