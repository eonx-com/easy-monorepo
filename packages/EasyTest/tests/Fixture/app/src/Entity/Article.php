<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article
{
    /**
     * @param array<string, string> $metadata
     */
    public function __construct(
        #[ORM\Column(type: Types::INTEGER)]
        #[ORM\Id]
        private int $id,
        #[ORM\JoinColumn(nullable: false)]
        #[ORM\ManyToOne(targetEntity: Author::class, inversedBy: 'articles')]
        private Author $author,
        #[ORM\Column(type: Types::STRING, length: 255)]
        private string $title,
        #[ORM\Embedded(class: Price::class)]
        private Price $price,
        #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
        private DateTimeImmutable $publishedAt,
        #[ORM\Column(type: Types::JSON)]
        private array $metadata,
        #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
        private ?string $summary = null,
    ) {
        $author->getArticles()
            ->add($this);
    }

    public function getAuthor(): Author
    {
        return $this->author;
    }

    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @return array<string, string>
     */
    public function getMetadata(): array
    {
        return $this->metadata;
    }

    public function getPrice(): Price
    {
        return $this->price;
    }

    public function getPublishedAt(): DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function getTitle(): string
    {
        return $this->title;
    }
}
