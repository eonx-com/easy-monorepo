<?php
declare(strict_types=1);

namespace EonX\EasySchedule\Tests\Fixture\App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class SomeEntity
{
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\Id]
    protected int $id = 1;
}
