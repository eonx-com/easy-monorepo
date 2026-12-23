<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
class Author
{
    /**
     * @var \Doctrine\Common\Collections\Collection<int, \EonX\EasyTest\Tests\Fixture\App\Entity\Article>
     */
    #[ORM\OneToMany(targetEntity: Article::class, mappedBy: 'author')]
    private Collection $articles;

    public function __construct(
        #[ORM\Column(type: 'uuid')]
        #[ORM\Id]
        private Uuid $id,
        #[ORM\Column(type: Types::STRING, length: 255)]
        private string $name,
    ) {
        $this->articles = new ArrayCollection();
    }

    /**
     * @return \Doctrine\Common\Collections\Collection<int, \EonX\EasyTest\Tests\Fixture\App\Entity\Article>
     */
    public function getArticles(): Collection
    {
        return $this->articles;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
