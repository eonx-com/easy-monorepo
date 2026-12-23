<?php
declare(strict_types=1);

namespace EonX\EasyEncryption\Tests\Fixture\App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use EonX\EasyEncryption\Encryptable\Attribute\EncryptableField;
use EonX\EasyEncryption\Encryptable\Encryptable\EncryptableInterface;
use EonX\EasyEncryption\Encryptable\Encryptable\EncryptableTrait;

#[ORM\Entity]
class Customer implements EncryptableInterface
{
    use EncryptableTrait;

    #[ORM\Column(type: Types::TEXT)]
    protected string $encryptedData;

    #[ORM\Column(type: Types::STRING, length: 255)]
    protected string $encryptionKeyName;

    #[EncryptableField]
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[ORM\Id]
    private string $id;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $status = 'new';

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function setId(string $id): self
    {
        $this->id = $id;

        return $this;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }
}
