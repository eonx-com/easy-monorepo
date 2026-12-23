<?php
declare(strict_types=1);

namespace EonX\EasyTest\Tests\Fixture\App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Embeddable]
final class Price
{
    public function __construct(
        #[ORM\Column(type: Types::INTEGER)]
        private int $amount,
        #[ORM\Column(type: Types::STRING, length: 3)]
        private string $currency,
    ) {}

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }
}
