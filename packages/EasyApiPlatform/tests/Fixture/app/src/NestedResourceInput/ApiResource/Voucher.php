<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ApiResource(
    operations: [
        new Get(),
        new Patch(),
    ],
    normalizationContext: [
        'groups' => ['basket:read'],
    ],
    denormalizationContext: [
        'groups' => ['basket:write'],
    ],
    openapi: false,
)]
#[ORM\DiscriminatorColumn(name: 'type', type: Types::STRING)]
#[ORM\DiscriminatorMap([
    'item' => ItemVoucher::class,
    'plain' => Voucher::class,
])]
#[ORM\Entity]
#[ORM\InheritanceType('SINGLE_TABLE')]
class Voucher
{
    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\Column(type: Types::STRING)]
    private string $code = '';

    #[Groups(['basket:read'])]
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Id]
    private int $id;

    public function getCode(): string
    {
        return $this->code;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function setId(int $id): self
    {
        $this->id = $id;

        return $this;
    }
}
