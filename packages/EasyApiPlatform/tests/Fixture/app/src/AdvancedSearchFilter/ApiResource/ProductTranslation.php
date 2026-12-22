<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Link;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ApiResource(
    operations: [
        new Get(
            uriTemplate: '/product-translations/{locale}/{productId}',
            uriVariables: [
                'locale' => new Link(fromClass: self::class, identifiers: ['locale']),
                'productId' => new Link(fromClass: self::class, identifiers: ['productId']),
            ]
        ),
    ],
    openapi: false,
)]
#[ORM\Entity]
class ProductTranslation
{
    #[ORM\Column(type: Types::STRING)]
    #[ORM\Id]
    private string $locale;

    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\Id]
    private int $productId;

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function setLocale(string $locale): self
    {
        $this->locale = $locale;

        return $this;
    }

    public function setProductId(int $productId): self
    {
        $this->productId = $productId;

        return $this;
    }
}
