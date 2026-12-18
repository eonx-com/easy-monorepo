<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\StateProcessor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;

/**
 * @implements \ApiPlatform\State\ProcessorInterface<\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketInput|\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketConstructorInput|\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\DiscriminatedBasketInput, \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket>
 */
final readonly class BasketInputStateProcessor implements ProcessorInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @param \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketInput|\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\BasketConstructorInput|\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject\DiscriminatedBasketInput $data
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Basket
    {
        $basket = new Basket()
            ->setName($data->name);

        $this->entityManager->persist($basket);
        $this->entityManager->flush();

        return $basket;
    }
}
