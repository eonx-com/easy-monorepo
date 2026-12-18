<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use Doctrine\DBAL\Types\Types;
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
class PointsReward extends Reward
{
    #[ApiProperty(writableLink: false)]
    #[Groups(['basket:write'])]
    #[ORM\JoinColumn(name: 'points_item_id', nullable: true)]
    #[ORM\ManyToOne(targetEntity: BasketItem::class)]
    private ?BasketItem $item = null;

    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\Column(type: Types::INTEGER)]
    private int $points = 0;

    public function getItem(): ?BasketItem
    {
        return $this->item;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function setItem(?BasketItem $item): self
    {
        $this->item = $item;

        return $this;
    }

    public function setPoints(int $points): self
    {
        $this->points = $points;

        return $this;
    }
}
