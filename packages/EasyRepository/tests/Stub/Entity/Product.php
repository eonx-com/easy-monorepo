<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Stub\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'products')]
class Product
{
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue]
    #[ORM\Id]
    protected int $id;

    public function __construct(
        #[ORM\Column(type: Types::STRING, length: 255)]
        protected string $name,
    ) {}
}
