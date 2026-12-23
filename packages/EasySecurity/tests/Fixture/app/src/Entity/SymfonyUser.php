<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Entity;

use Deprecated;
use EonX\EasySecurity\Common\Entity\UserInterface;
use Symfony\Component\Security\Core\User\UserInterface as SymfonyUserInterface;

final readonly class SymfonyUser implements SymfonyUserInterface, UserInterface
{
    /**
     * @param non-empty-string $userIdentifier
     */
    public function __construct(
        private string $userIdentifier,
    ) {}

    #[Deprecated]
    public function eraseCredentials(): void {}

    /**
     * @return string[]
     */
    public function getRoles(): array
    {
        return [];
    }

    public function getUserIdentifier(): string
    {
        return $this->userIdentifier;
    }
}
