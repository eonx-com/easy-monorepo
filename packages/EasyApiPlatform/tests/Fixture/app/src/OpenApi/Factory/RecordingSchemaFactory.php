<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\OpenApi\Factory;

use ApiPlatform\JsonSchema\Schema;
use ApiPlatform\JsonSchema\SchemaFactoryInterface;
use ApiPlatform\Metadata\Operation;

final class RecordingSchemaFactory implements SchemaFactoryInterface
{
    /**
     * @var string[]
     */
    private array $classNames = [];

    public function __construct(
        private readonly SchemaFactoryInterface $decorated,
    ) {}

    public function buildSchema(
        string $className,
        string $format = 'json',
        string $type = Schema::TYPE_OUTPUT,
        ?Operation $operation = null,
        ?Schema $schema = null,
        ?array $serializerContext = null,
        bool $forceCollection = false,
    ): Schema {
        $this->classNames[] = $className;

        return $this->decorated->buildSchema(
            $className,
            $format,
            $type,
            $operation,
            $schema,
            $serializerContext,
            $forceCollection
        );
    }

    /**
     * @return string[]
     */
    public function getClassNames(): array
    {
        return $this->classNames;
    }
}
