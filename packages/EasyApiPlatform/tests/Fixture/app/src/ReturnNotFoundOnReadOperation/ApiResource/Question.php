<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\ReturnNotFoundOnReadOperation\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ApiResource(
    operations: [
        new Post(),
        new Post(
            uriTemplate: '/questions/{id}/mark-as-answered',
            status: 200,
            input: false
        ),
        new Post(
            uriTemplate: '/questions/{id}/close',
            status: 200,
            security: 'object.getId() > 1',
            input: false
        ),
        new Put(
            uriTemplate: '/questions/{id}/mark-as-answered',
            status: 200,
            input: false,
            allowCreate: true
        ),
    ],
    openapi: false,
)]
#[ORM\Entity]
class Question
{
    #[ORM\Column(type: Types::INTEGER)]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Id]
    private int $id;

    #[Orm\Column(type: Types::STRING, nullable: true)]
    private string $question;

    public function getId(): int
    {
        return $this->id;
    }

    public function getQuestion(): string
    {
        return $this->question;
    }

    public function setId(int $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function setQuestion(string $question): self
    {
        $this->question = $question;

        return $this;
    }
}
