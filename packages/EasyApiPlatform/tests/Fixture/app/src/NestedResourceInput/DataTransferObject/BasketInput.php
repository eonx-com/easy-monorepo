<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use ApiPlatform\Metadata\ApiProperty;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItemInterface;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Currency;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedPath;

final class BasketInput
{
    #[Context(denormalizationContext: ['groups' => ['basket:write', 'currency:write']])]
    #[Groups(['basket:write'])]
    public ?Currency $contextCurrency = null;

    /**
     * @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem[]
     */
    #[Groups(['basket:write'])]
    public array $extraItems = [];

    #[ApiProperty(writableLink: true)]
    #[Groups(['basket:write'])]
    public ?BasketItemInterface $itemReference = null;

    /**
     * @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem[]
     */
    #[ApiProperty(writableLink: false)]
    #[Groups(['basket:write'])]
    public array $linkedItems = [];

    #[Groups(['basket:write'])]
    public ?BasketItem $mainItem = null;

    #[Groups(['basket:write'])]
    public string $name = '';

    #[Context(denormalizationContext: ['groups' => ['basket:reference']])]
    #[Groups(['basket:write'])]
    public ?BasketItem $narrowedItem = null;

    #[Groups(['basket:write'])]
    #[SerializedPath('[relations][primaryItem]')]
    public ?BasketItem $primaryItem = null;

    #[ApiProperty(writableLink: true)]
    #[Groups(['basket:write'])]
    public BasketItem|Currency|null $reference = null;

    /**
     * @var array<\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem|\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Currency>
     */
    #[ApiProperty(writableLink: true)]
    #[Groups(['basket:write'])]
    public array $references = [];

    #[Groups(['basket:write'])]
    public ?BasketSectionInput $section = null;

    /**
     * @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketSectionInput[]
     */
    #[Groups(['basket:write'])]
    public array $sections = [];

    #[Groups(['basket:write'])]
    public ?BasketSectionInterface $typedSection = null;
}
