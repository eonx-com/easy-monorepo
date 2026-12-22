<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Fixture\App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class SomeEntity
{
    #[ORM\Column(type: 'string')]
    #[ORM\Id]
    protected string $id = 'some-id';
}
