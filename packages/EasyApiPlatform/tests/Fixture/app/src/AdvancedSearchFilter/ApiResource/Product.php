<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Uid\Uuid;

#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(
            parameters: [
                'externalId' => new QueryParameter(filter: 'app.advanced_search_filter.product'),
                'id' => new QueryParameter(filter: 'app.advanced_search_filter.product'),
                'name[partial]' => new QueryParameter(
                    filter: 'app.advanced_search_filter.product',
                    property: 'name[partial]'
                ),
                'name[start]' => new QueryParameter(
                    filter: 'app.advanced_search_filter.product',
                    property: 'name[start]'
                ),
                'replacedProductId' => new QueryParameter(filter: 'app.advanced_search_filter.product'),
                'supplier' => new QueryParameter(filter: 'app.advanced_search_filter.product'),
            ]
        ),
        new GetCollection(
            uriTemplate: '/products-with-unknown-filter-strategy',
            parameters: [
                'name' => new QueryParameter(filter: 'app.advanced_search_filter.product_with_unknown_strategy'),
            ]
        ),
    ],
    normalizationContext: [
        'groups' => ['product:read'],
    ],
    openapi: false,
)]
#[ORM\Entity]
class Product
{
    #[ORM\Column(type: 'uuid')]
    private Uuid $externalId;

    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Id]
    private int $id;

    #[Groups(['product:read'])]
    #[ORM\Column(type: Types::STRING)]
    private string $name;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    private ?int $replacedProductId = null;

    #[ORM\JoinColumn(referencedColumnName: 'code', nullable: true)]
    #[ORM\ManyToOne(targetEntity: Supplier::class)]
    private ?Supplier $supplier = null;

    #[ORM\JoinColumn(referencedColumnName: 'code', nullable: true)]
    #[ORM\ManyToOne(targetEntity: Warehouse::class)]
    private ?Warehouse $warehouse = null;

    public function __construct()
    {
        $this->externalId = Uuid::v7();
    }

    public function getExternalId(): Uuid
    {
        return $this->externalId;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getReplacedProductId(): ?int
    {
        return $this->replacedProductId;
    }

    public function getSupplier(): ?Supplier
    {
        return $this->supplier;
    }

    public function getWarehouse(): ?Warehouse
    {
        return $this->warehouse;
    }

    public function setId(int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function setReplacedProductId(?int $replacedProductId): self
    {
        $this->replacedProductId = $replacedProductId;

        return $this;
    }

    public function setSupplier(?Supplier $supplier): self
    {
        $this->supplier = $supplier;

        return $this;
    }

    public function setWarehouse(?Warehouse $warehouse): self
    {
        $this->warehouse = $warehouse;

        return $this;
    }
}
