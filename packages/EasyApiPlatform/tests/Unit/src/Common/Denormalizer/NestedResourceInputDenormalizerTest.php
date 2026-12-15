<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\Common\Denormalizer;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Exception\PropertyNotFoundException;
use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use EonX\EasyApiPlatform\Common\Denormalizer\NestedResourceInputDenormalizer;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Mapping\ClassDiscriminatorResolverInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class NestedResourceInputDenormalizerTest extends AbstractUnitTestCase
{
    /**
     * @see testItFailsWhenPropertyOfIriIsUnknown
     */
    public static function provideIriWithUnknownProperty(): iterable
    {
        yield 'path not directly under the checked object' => [
            'path' => 'section.featuredItem',
            'isPropertyFound' => true,
        ];

        yield 'property without metadata in the checked classes' => [
            'path' => 'featuredItem',
            'isPropertyFound' => false,
        ];
    }

    #[DataProvider('provideIriWithUnknownProperty')]
    public function testItFailsWhenPropertyOfIriIsUnknown(string $path, bool $isPropertyFound): void
    {
        $propertyMetadataFactory = $isPropertyFound
            ? self::getService(PropertyMetadataFactoryInterface::class)
            : new class implements PropertyMetadataFactoryInterface {
                public function create(string $resourceClass, string $property, array $options = []): ApiProperty
                {
                    throw new PropertyNotFoundException();
                }
            };
        $denormalizer = new NestedResourceInputDenormalizer(
            self::getService(IriConverterInterface::class),
            $propertyMetadataFactory,
            self::getService(ResourceClassResolverInterface::class),
            self::getService(ClassDiscriminatorResolverInterface::class)
        );
        $denormalizer->setDenormalizer(new readonly class ($denormalizer, $path) implements DenormalizerInterface {
            public function __construct(
                private NestedResourceInputDenormalizer $denormalizer,
                private string $path,
            ) {}

            public function denormalize(
                mixed $data,
                string $type,
                ?string $format = null,
                array $context = [],
            ): mixed {
                if (\is_string($data)) {
                    return new BasketItem();
                }

                $context['deserialization_path'] = $this->path;

                return $this->denormalizer->denormalize('/basket-items/1', BasketItem::class, $format, $context);
            }

            public function getSupportedTypes(?string $format): array
            {
                return ['*' => false];
            }

            public function supportsDenormalization(
                mixed $data,
                string $type,
                ?string $format = null,
                array $context = [],
            ): bool {
                return true;
            }
        });

        try {
            $denormalizer->denormalize(
                [
                    'section' => [
                        'featuredItem' => '/basket-items/1',
                    ],
                ],
                Basket::class,
                'json'
            );

            self::fail('NotNormalizableValueException was not thrown.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame($path, $exception->getPath());
            self::assertSame(['array'], $exception->getExpectedTypes());
        }
    }
}
