<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketConstructorInput;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketInput;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\DiscriminatedBasketInput;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\StateProcessor\BasketInputStateProcessor;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\StateProcessor\BasketRenameStateProcessor;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

#[ApiResource(
    operations: [
        new Get(),
        new Post(),
        new Put(),
        new Patch(
            inputFormats: [
                'json' => ['application/merge-patch+json'],
                'jsonld' => ['application/ld+json'],
            ],
            denormalizationContext: [
                'deep_object_to_populate' => true,
                'groups' => ['basket:write'],
            ]
        ),
        new Post(
            uriTemplate: '/baskets/from-input',
            input: BasketInput::class,
            processor: BasketInputStateProcessor::class
        ),
        new Post(
            uriTemplate: '/baskets/from-discriminated-input',
            input: DiscriminatedBasketInput::class,
            processor: BasketInputStateProcessor::class
        ),
        new Post(
            uriTemplate: '/baskets/from-constructor-input',
            input: BasketConstructorInput::class,
            processor: BasketInputStateProcessor::class
        ),
        new Put(
            uriTemplate: '/baskets/{id}/rename',
            input: BasketItem::class,
            processor: BasketRenameStateProcessor::class
        ),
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
class Basket
{
    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\JoinColumn(nullable: true)]
    #[ORM\OneToOne(targetEntity: BasketItem::class, cascade: ['persist'])]
    #[SerializedName('backup_item')]
    private ?BasketItem $backupItem = null;

    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\JoinColumn(nullable: true)]
    #[ORM\ManyToOne(targetEntity: Currency::class)]
    private ?Currency $currency = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Id]
    private int $id;

    /**
     * @var \Doctrine\Common\Collections\Collection<int, \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem>
     */
    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\OneToMany(targetEntity: BasketItem::class, mappedBy: 'basket', cascade: ['persist'])]
    private Collection $items;

    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\JoinColumn(nullable: true)]
    #[ORM\OneToOne(targetEntity: BasketItem::class, cascade: ['persist'])]
    private ?BasketItem $mainItem = null;

    #[Groups(['basket:read', 'basket:write'])]
    #[ORM\Column(type: Types::STRING)]
    private string $name = '';

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function addItem(BasketItem $item): self
    {
        if ($this->items->contains($item) === false) {
            $this->items->add($item);
            $item->setBasket($this);
        }

        return $this;
    }

    public function getBackupItem(): ?BasketItem
    {
        return $this->backupItem;
    }

    public function getCurrency(): ?Currency
    {
        return $this->currency;
    }

    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @return \Doctrine\Common\Collections\Collection<int, \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function getMainItem(): ?BasketItem
    {
        return $this->mainItem;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function removeItem(BasketItem $item): self
    {
        $this->items->removeElement($item);

        return $this;
    }

    public function setBackupItem(?BasketItem $backupItem): self
    {
        $this->backupItem = $backupItem;

        return $this;
    }

    public function setCurrency(?Currency $currency): self
    {
        $this->currency = $currency;

        return $this;
    }

    public function setId(int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function setMainItem(?BasketItem $mainItem): self
    {
        $this->mainItem = $mainItem;

        return $this;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }
}
