<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use Symfony\Component\Serializer\Attribute\Groups;

final class FeaturedBasketSectionInput implements BasketSectionInterface, GroupedBasketSectionInterface
{
    #[Groups(['basket:write'])]
    public ?BasketItem $featuredItem = null;

    #[Groups(['basket:write'])]
    public ?BasketItem $highlightedItem = null;
}
