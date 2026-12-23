<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\AdvancedSearchFilter\ApiResource;

use ApiPlatform\Metadata\ApiResource;
use BadMethodCallException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * @method string getCode()
 */
#[ApiResource(
    openapi: false,
)]
#[ORM\Entity]
class Warehouse
{
    public function __construct(
        #[ORM\Column(type: Types::STRING)]
        #[ORM\Id]
        private string $code,
    ) {}

    public function __call(string $name, array $arguments): string
    {
        return $name === 'getCode' ? $this->code : throw new BadMethodCallException($name);
    }
}
