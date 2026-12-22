<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use Symfony\Component\Serializer\Attribute\Groups;

final class TypedBasketSectionInput implements BasketSectionInterface
{
    #[Groups(['basket:write'])]
    public ?BasketItem $featuredItem = null;
}
