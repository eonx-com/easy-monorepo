<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Common\Denormalizer;

use ApiPlatform\Metadata\Exception\ExceptionInterface;
use ApiPlatform\Metadata\Exception\PropertyNotFoundException;
use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use ApiPlatform\Serializer\AbstractItemNormalizer;
use Doctrine\Persistence\Proxy as DoctrineProxy;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Mapping\ClassDiscriminatorResolverInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use WeakMap;

final class NestedResourceInputDenormalizer implements DenormalizerInterface, DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;

    private const string CONTEXT_CHECKED = 'easy_api_platform_nested_resource_input_checked';

    private const string CONTEXT_PARENT = 'easy_api_platform_nested_resource_input_parent';

    private const string IDENTIFIER_ATTRIBUTE = 'id';

    private const string JSON_LD_FORMAT = 'jsonld';

    private const string JSON_LD_IDENTIFIER_ATTRIBUTE = '@id';

    /**
     * @var \WeakMap<object, array<string, true>>
     */
    private WeakMap $populatedIris;

    /**
     * @param class-string[] $ignoredResources
     */
    public function __construct(
        private readonly IriConverterInterface $iriConverter,
        private readonly PropertyMetadataFactoryInterface $propertyMetadataFactory,
        private readonly ResourceClassResolverInterface $resourceClassResolver,
        private readonly ClassDiscriminatorResolverInterface $classDiscriminatorResolver,
        private readonly array $ignoredResources = [],
    ) {
        $this->populatedIris = new WeakMap();
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, ?array $context = null): mixed
    {
        $context ??= [];
        $path = $this->getPath($context);

        if (isset($context[self::CONTEXT_PARENT]) === false) {
            $this->populatedIris = new WeakMap();
        }

        if (isset($context[self::CONTEXT_PARENT])) {
            $this->assertNoExistingResource($data, $type, $format, $path, $context);
        }

        if (\is_array($data) && $this->isClassOrInterface($type)) {
            $context[self::CONTEXT_PARENT] = [
                'classes' => $this->getDataClasses($type, $context),
                'path' => $path,
            ];
        }

        $context[self::CONTEXT_CHECKED] = $this->getCheckedKey($type, $path);
        $result = $this->denormalizer->denormalize($data, $type, $format, $context);

        if (\is_string($data) && \is_object($result)) {
            $this->assertNoIri($data, $result::class, $path, $context);
        }

        return $result;
    }

    public function getSupportedTypes(?string $format): array
    {
        return ['*' => false];
    }

    public function supportsDenormalization(
        mixed $data,
        string $type,
        ?string $format = null,
        ?array $context = null,
    ): bool {
        $context ??= [];

        if (($context[self::CONTEXT_CHECKED] ?? null) === $this->getCheckedKey($type, $this->getPath($context))) {
            return false;
        }

        $isInsideCheckedDocument = isset($context[self::CONTEXT_PARENT]);

        if (\is_string($data)) {
            return $isInsideCheckedDocument && $this->isResourceClass($type);
        }

        return \is_array($data)
            && ($this->isResourceClass($type) || ($isInsideCheckedDocument && $this->isClassOrInterface($type)));
    }

    private function assertNoExistingResource(
        mixed $data,
        string $type,
        ?string $format,
        string $path,
        array $context,
    ): void {
        if (\is_string($data)) {
            if ($this->ignoredResources === [] && $this->isWritableLink($path, $context)) {
                throw $this->createIriException($data, $path);
            }

            return;
        }

        if (\is_array($data)
            && $this->isClassOrInterface($type)
            && $this->isInputOfParent($type, $path, $context) === false) {
            $this->assertNoIdentifier($data, $type, $format, $path, $context);
        }
    }

    /**
     * @param class-string $type
     */
    private function assertNoIdentifier(
        array $data,
        string $type,
        ?string $format,
        string $path,
        array $context,
    ): void {
        if ($this->isResourceClass($type) === false || $this->isIgnoredClass($type)) {
            return;
        }

        if ($format === self::JSON_LD_FORMAT) {
            $this->assertNoJsonLdIdentifier($data, $path, $context);

            return;
        }

        $id = $data[self::IDENTIFIER_ATTRIBUTE] ?? null;

        if ($id === null || isset($context[AbstractItemNormalizer::OBJECT_TO_POPULATE])) {
            return;
        }

        throw $this->createIdentifierException(self::IDENTIFIER_ATTRIBUTE, $id, $path);
    }

    private function assertNoIri(string $iri, string $type, string $path, array $context): void
    {
        if ($this->isIgnoredClass($type) === false && $this->isWritableLink($path, $context)) {
            throw $this->createIriException($iri, $path);
        }
    }

    private function assertNoJsonLdIdentifier(array $data, string $path, array $context): void
    {
        $iri = $data[self::JSON_LD_IDENTIFIER_ATTRIBUTE] ?? null;

        if ($iri === null) {
            return;
        }

        $objectToPopulate = $context[AbstractItemNormalizer::OBJECT_TO_POPULATE] ?? null;

        if ((\is_object($objectToPopulate) || \is_array($objectToPopulate))
            && \is_string($iri)
            && $this->isIriOfPopulatedValue($iri, $objectToPopulate)) {
            return;
        }

        throw $this->createIdentifierException(self::JSON_LD_IDENTIFIER_ATTRIBUTE, $iri, $path);
    }

    private function createIdentifierException(
        string $attribute,
        mixed $value,
        string $path,
    ): NotNormalizableValueException {
        return NotNormalizableValueException::createForUnexpectedDataType(
            \sprintf('The "%s" attribute cannot be used to reference an existing resource.', $attribute),
            $value,
            ['null'],
            $path === '' ? $attribute : $path . '.' . $attribute
        );
    }

    private function createIriException(string $iri, string $path): NotNormalizableValueException
    {
        return NotNormalizableValueException::createForUnexpectedDataType(
            'An IRI cannot be used to reference an existing resource in a nested document.',
            $iri,
            ['array'],
            $path
        );
    }

    private function findIri(object $resource): ?string
    {
        try {
            return $this->iriConverter->getIriFromResource($resource);
        } catch (ExceptionInterface) {
            return null;
        }
    }

    /**
     * @param array{classes: class-string[], path: string} $parent
     */
    private function findParentProperty(string $path, array $parent): ?string
    {
        $parentPrefix = $parent['path'] === '' ? '' : $parent['path'] . '.';

        if (\str_starts_with($path, $parentPrefix) === false) {
            return null;
        }

        $property = \substr($path, \strlen($parentPrefix));
        $keysPosition = \strpos($property, '[');

        if ($keysPosition !== false) {
            $keys = \substr($property, $keysPosition);
            $property = \substr($property, 0, $keysPosition);

            if (\str_contains($keys, '].')) {
                return null;
            }
        }

        return $property === '' || \str_contains($property, '.') ? null : $property;
    }

    private function getCheckedKey(string $type, string $path): string
    {
        return $type . '@' . $path;
    }

    /**
     * @param class-string $type
     *
     * @return class-string[]
     */
    private function getDataClasses(string $type, array $context): array
    {
        $classes = $this->getMappedClasses($type);
        $objectToPopulate = $context[AbstractItemNormalizer::OBJECT_TO_POPULATE] ?? null;

        if ($objectToPopulate instanceof $type) {
            $parentClass = \get_parent_class($objectToPopulate);
            $classes[] = $objectToPopulate instanceof DoctrineProxy && $parentClass !== false
                ? $parentClass
                : $objectToPopulate::class;
        }

        return \array_values(\array_unique($classes));
    }

    private function getFactoryOptions(array $context): array
    {
        $options = [
            'api_allow_update' => $context['api_allow_update'] ?? false,
        ];

        if (isset($context[AbstractItemNormalizer::GROUPS])) {
            $options['serializer_groups'] = (array) $context[AbstractItemNormalizer::GROUPS];
        }

        $rootOperation = $context['root_operation'] ?? null;

        if ($rootOperation instanceof Operation) {
            $options['normalization_groups'] = $rootOperation->getNormalizationContext()['groups'] ?? null;
            $options['denormalization_groups'] = $rootOperation->getDenormalizationContext()['groups'] ?? null;
            $options['operation_name'] = $rootOperation->getName();
        }

        return $options;
    }

    /**
     * @return array<string, true>
     */
    private function getIris(iterable $resources): array
    {
        $iris = [];

        foreach ($resources as $resource) {
            $iri = \is_object($resource) ? $this->findIri($resource) : null;

            if ($iri !== null) {
                $iris[$iri] = true;
            }
        }

        return $iris;
    }

    /**
     * @param class-string $type
     *
     * @return class-string[]
     */
    private function getMappedClasses(string $type): array
    {
        $classes = [$type];
        $pendingClasses = [$type];

        while ($pendingClasses !== []) {
            $pendingClass = \array_shift($pendingClasses);
            $mapping = $this->classDiscriminatorResolver->getMappingForClass($pendingClass);

            foreach ($mapping?->getTypesMapping() ?? [] as $mappedClass) {
                if ($this->isClassOrInterface($mappedClass) && \in_array($mappedClass, $classes, true) === false) {
                    $classes[] = $mappedClass;
                    $pendingClasses[] = $mappedClass;
                }
            }
        }

        return $classes;
    }

    private function getPath(array $context): string
    {
        $path = $context['deserialization_path'] ?? null;

        return \is_string($path) ? $path : '';
    }

    /**
     * @phpstan-assert-if-true class-string $type
     */
    private function isClassOrInterface(string $type): bool
    {
        return \class_exists($type) || \interface_exists($type);
    }

    private function isIgnoredClass(string $class): bool
    {
        return \array_any(
            $this->ignoredResources,
            static fn(string $ignoredResource): bool => \is_a($class, $ignoredResource, true)
        );
    }

    private function isInputOfParent(string $type, string $path, array $context): bool
    {
        return ($context['api_platform_input_class'] ?? null) === $type
            && $path === $context[self::CONTEXT_PARENT]['path'];
    }

    private function isIriOfPopulatedValue(string $iri, object|array $populatedValue): bool
    {
        if (\is_array($populatedValue)) {
            return isset($this->getIris($populatedValue)[$iri]);
        }

        $this->populatedIris[$populatedValue] ??= $this->getIris(
            $this->isResourceClass($populatedValue::class) || \is_iterable($populatedValue) === false
                ? [$populatedValue]
                : $populatedValue
        );

        return isset($this->populatedIris[$populatedValue][$iri]);
    }

    private function isResourceClass(string $type): bool
    {
        return $this->isClassOrInterface($type) && $this->resourceClassResolver->isResourceClass($type);
    }

    private function isWritableLink(string $path, array $context): bool
    {
        /** @var array{classes: class-string[], path: string} $parent */
        $parent = $context[self::CONTEXT_PARENT];
        $property = $this->findParentProperty($path, $parent);

        if ($property === null) {
            return true;
        }

        $isPropertyFound = false;

        foreach ($parent['classes'] as $class) {
            try {
                $propertyMetadata = $this->propertyMetadataFactory->create(
                    $class,
                    $property,
                    $this->getFactoryOptions($context)
                );
            } catch (PropertyNotFoundException) {
                continue;
            }

            if ($propertyMetadata->isWritableLink() === true) {
                return true;
            }

            $isPropertyFound = true;
        }

        return $isPropertyFound === false;
    }
}
