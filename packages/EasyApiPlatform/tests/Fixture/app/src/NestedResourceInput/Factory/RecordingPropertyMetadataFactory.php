<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\Factory;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;

final class RecordingPropertyMetadataFactory implements PropertyMetadataFactoryInterface
{
    /**
     * @var array<int, array{string, string, array}>
     */
    private array $calls = [];

    public function __construct(
        private readonly PropertyMetadataFactoryInterface $decorated,
    ) {}

    public function create(string $resourceClass, string $property, array $options = []): ApiProperty
    {
        $this->calls[] = [$resourceClass, $property, $options];

        return $this->decorated->create($resourceClass, $property, $options);
    }

    /**
     * @return array<int, array{string, string, array}>
     */
    public function getCalls(): array
    {
        return $this->calls;
    }
}
