<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\Inheritance\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Car extends Vehicle
{
    #[ORM\Column(type: Types::STRING, length: 128, nullable: true)]
    private ?string $model = null;

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): self
    {
        $this->model = $model;

        return $this;
    }
}
