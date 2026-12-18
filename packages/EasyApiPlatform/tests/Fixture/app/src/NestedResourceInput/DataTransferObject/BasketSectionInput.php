<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use ApiPlatform\Metadata\ApiProperty;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Currency;
use Symfony\Component\Serializer\Attribute\Groups;

final class BasketSectionInput
{
    /**
     * @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Currency[]
     */
    #[ApiProperty(writableLink: false)]
    #[Groups(['basket:write'])]
    public array $currencies = [];

    #[Groups(['basket:write'])]
    public ?Currency $currency = null;

    #[Groups(['basket:write'])]
    public ?BasketItem $featuredItem = null;

    #[Groups(['basket:write'])]
    public string $title = '';
}
