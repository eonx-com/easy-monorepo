<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\StateProcessor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;

/**
 * @implements \ApiPlatform\State\ProcessorInterface<\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem, \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket>
 */
final readonly class BasketRenameStateProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Basket
    {
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket $basket */
        $basket = $context['previous_data'];
        $basket->setName($data->getName());
        $this->entityManager->flush();

        return $basket;
    }
}
