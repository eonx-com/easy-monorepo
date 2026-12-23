<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Fixture\App\Inheritance\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\DiscriminatorColumn(name: 'type', type: Types::STRING)]
#[ORM\DiscriminatorMap(['car' => Car::class, 'vehicle' => self::class])]
#[ORM\Entity]
#[ORM\InheritanceType('SINGLE_TABLE')]
class Vehicle extends AbstractVehicle
{
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    private int $id;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }
}
