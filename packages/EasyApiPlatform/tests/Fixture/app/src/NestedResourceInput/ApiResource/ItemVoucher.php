<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new Get(),
    ],
    normalizationContext: [
        'groups' => ['basket:read'],
    ],
    denormalizationContext: [
        'groups' => ['basket:write'],
    ],
    openapi: false,
)]
#[ORM\Entity]
class ItemVoucher extends Voucher
{
    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\JoinColumn(nullable: true)]
    #[ORM\OneToOne(targetEntity: BasketItem::class, cascade: ['persist'])]
    private ?BasketItem $item = null;

    public function getItem(): ?BasketItem
    {
        return $this->item;
    }

    public function setItem(?BasketItem $item): self
    {
        $this->item = $item;

        return $this;
    }
}
