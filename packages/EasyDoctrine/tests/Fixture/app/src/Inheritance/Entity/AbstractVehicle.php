<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\Inheritance\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class AbstractVehicle
{
    #[ORM\Column(type: Types::STRING, length: 128, nullable: true)]
    private ?string $brand = null;

    public function getBrand(): ?string
    {
        return $this->brand;
    }

    public function setBrand(?string $brand): static
    {
        $this->brand = $brand;

        return $this;
    }
}
