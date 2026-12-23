<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\Common\Denormalizer;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\Exception\PropertyNotFoundException;
use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use ApiPlatform\Serializer\AbstractItemNormalizer;
use Closure;
use Doctrine\Common\Collections\ArrayCollection;
use EmptyIterator;
use EonX\EasyApiPlatform\Common\Denormalizer\NestedResourceInputDenormalizer;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Gift;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\ItemVoucher;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Voucher;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\Factory\RecordingPropertyMetadataFactory;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\Proxy\ItemVoucherProxy;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use Iterator;
use IteratorAggregate;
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
            'parentPath' => '',
            'isPropertyFound' => true,
        ];

        yield 'path with keys not directly under the checked object' => [
            'path' => 'section[0].featuredItem[1]',
            'parentPath' => '',
            'isPropertyFound' => true,
        ];

        yield 'property without metadata in the checked classes' => [
            'path' => 'featuredItem',
            'parentPath' => '',
            'isPropertyFound' => false,
        ];

        yield 'path outside of the checked object' => [
            'path' => 'section[1].mainItem',
            'parentPath' => 'section[0]',
            'isPropertyFound' => true,
        ];
    }

    /**
     * @see testItSucceedsWithJsonLdIdOfPopulatedValue
     */
    public static function providePopulatedValue(): iterable
    {
        yield 'array of resources' => [
            'populatedValue' => static fn(): array => [self::createItem(1), self::createItem(2)],
            'iri' => '/basket-items/2',
        ];

        yield 'array with resource without identifier' => [
            'populatedValue' => static fn(): array => [new Gift(), self::createItem(2)],
            'iri' => '/basket-items/2',
        ];

        yield 'iterable resource' => [
            'populatedValue' => static fn(): BasketItem => new class extends BasketItem implements IteratorAggregate {
                public function __construct()
                {
                    $this->setId(3);
                }

                public function getIterator(): Iterator
                {
                    return new EmptyIterator();
                }
            },
            'iri' => '/basket-items/3',
        ];
    }

    public function testItFailsWhenCustomDenormalizerPassesNestedDocumentAtParentPath(): void
    {
        $denormalizer = $this->createDenormalizerOfPopulatedValue();

        try {
            $denormalizer->denormalize(
                [
                    'mainItem' => [
                        '@id' => '/basket-items/1',
                    ],
                    'path' => '',
                ],
                Basket::class,
                'jsonld'
            );

            self::fail('NotNormalizableValueException was not thrown.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('@id', $exception->getPath());
            self::assertSame(['null'], $exception->getExpectedTypes());
        }
    }

    public function testItFailsWhenJsonLdIdIsNotInPopulatedArray(): void
    {
        $denormalizer = $this->createDenormalizerOfPopulatedValue();

        try {
            $this->denormalizeJsonLdIdOfPopulatedValue($denormalizer, [self::createItem(1)], '/basket-items/2');

            self::fail('NotNormalizableValueException was not thrown.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('mainItem.@id', $exception->getPath());
            self::assertSame(['null'], $exception->getExpectedTypes());
        }
    }

    public function testItFailsWhenNestedDocumentHasClassOfOperationInput(): void
    {
        $denormalizer = $this->createDenormalizerOfPopulatedValue();

        try {
            $denormalizer->denormalize(
                [
                    'mainItem' => [
                        '@id' => '/basket-items/1',
                    ],
                ],
                Basket::class,
                'jsonld',
                ['api_platform_input_class' => BasketItem::class]
            );

            self::fail('NotNormalizableValueException was not thrown.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('mainItem.@id', $exception->getPath());
            self::assertSame(['null'], $exception->getExpectedTypes());
        }
    }

    #[DataProvider('provideIriWithUnknownProperty')]
    public function testItFailsWhenPropertyOfIriIsUnknown(
        string $path,
        string $parentPath,
        bool $isPropertyFound,
    ): void {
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
                'json',
                ['deserialization_path' => $parentPath]
            );

            self::fail('NotNormalizableValueException was not thrown.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame($path, $exception->getPath());
            self::assertSame(['array'], $exception->getExpectedTypes());
        }
    }

    public function testItFailsWhenPropertyOfPopulatedDoctrineProxyHasIri(): void
    {
        $denormalizer = $this->createDenormalizerOfPopulatedValue();

        try {
            $denormalizer->denormalize(
                [
                    'mainItem' => '/basket-items/1',
                    'path' => 'item',
                ],
                Voucher::class,
                'json',
                [
                    AbstractItemNormalizer::GROUPS => ['basket:write'],
                    AbstractItemNormalizer::OBJECT_TO_POPULATE => new ItemVoucherProxy(),
                ]
            );

            self::fail('NotNormalizableValueException was not thrown.');
        } catch (NotNormalizableValueException $exception) {
            self::assertSame('item', $exception->getPath());
            self::assertSame(['array'], $exception->getExpectedTypes());
        }
    }

    public function testItReadsPropertyMetadataWithOptionsOfOperation(): void
    {
        $propertyMetadataFactory = new RecordingPropertyMetadataFactory(
            self::getService(PropertyMetadataFactoryInterface::class)
        );
        $denormalizer = $this->createDenormalizerOfPopulatedValue($propertyMetadataFactory);

        $denormalizer->denormalize(
            [
                'mainItem' => '/currencies/1',
                'path' => 'currency',
            ],
            Basket::class,
            'json',
            [
                AbstractItemNormalizer::GROUPS => ['some-group'],
                'api_allow_update' => true,
                'root_operation' => new Patch(
                    normalizationContext: ['groups' => ['basket:read']],
                    denormalizationContext: ['groups' => ['basket:write']],
                    name: 'some-operation'
                ),
            ]
        );

        $expectedCall = [
            Basket::class,
            'currency',
            [
                'api_allow_update' => true,
                'denormalization_groups' => ['basket:write'],
                'normalization_groups' => ['basket:read'],
                'operation_name' => 'some-operation',
                'serializer_groups' => ['some-group'],
            ],
        ];
        self::assertEquals([$expectedCall, $expectedCall], $propertyMetadataFactory->getCalls());
    }

    public function testItSucceedsWhenOnlyPopulatedClassHasMetadataOfProperty(): void
    {
        $denormalizer = $this->createDenormalizerOfPopulatedValue(
            new class implements PropertyMetadataFactoryInterface {
                public function create(string $resourceClass, string $property, array $options = []): ApiProperty
                {
                    return $resourceClass === ItemVoucher::class
                        ? new ApiProperty(writableLink: false)
                        : throw new PropertyNotFoundException();
                }
            }
        );

        $result = $denormalizer->denormalize(
            [
                'mainItem' => '/basket-items/1',
                'path' => 'item',
            ],
            Voucher::class,
            'json',
            [AbstractItemNormalizer::OBJECT_TO_POPULATE => new ItemVoucher()]
        );

        self::assertInstanceOf(BasketItem::class, $result);
    }

    public function testItSucceedsWithJsonLdIdOfItemAddedToPopulatedCollectionAfterPreviousCall(): void
    {
        $items = new ArrayCollection([self::createItem(1)]);
        $denormalizer = $this->createDenormalizerOfPopulatedValue();
        $this->denormalizeJsonLdIdOfPopulatedValue($denormalizer, $items, '/basket-items/1');
        $items->add(self::createItem(2));

        $result = $this->denormalizeJsonLdIdOfPopulatedValue($denormalizer, $items, '/basket-items/2');

        self::assertInstanceOf(BasketItem::class, $result);
    }

    /**
     * @param \Closure(): (object|array) $populatedValue
     */
    #[DataProvider('providePopulatedValue')]
    public function testItSucceedsWithJsonLdIdOfPopulatedValue(Closure $populatedValue, string $iri): void
    {
        $denormalizer = $this->createDenormalizerOfPopulatedValue();

        $result = $this->denormalizeJsonLdIdOfPopulatedValue($denormalizer, $populatedValue(), $iri);

        self::assertInstanceOf(BasketItem::class, $result);
    }

    private static function createItem(int $id): BasketItem
    {
        return new BasketItem()
            ->setId($id);
    }

    private function createDenormalizerOfPopulatedValue(
        ?PropertyMetadataFactoryInterface $propertyMetadataFactory = null,
    ): NestedResourceInputDenormalizer {
        $denormalizer = new NestedResourceInputDenormalizer(
            self::getService(IriConverterInterface::class),
            $propertyMetadataFactory ?? self::getService(PropertyMetadataFactoryInterface::class),
            self::getService(ResourceClassResolverInterface::class),
            self::getService(ClassDiscriminatorResolverInterface::class)
        );
        $denormalizer->setDenormalizer(new readonly class ($denormalizer) implements DenormalizerInterface {
            public function __construct(
                private NestedResourceInputDenormalizer $denormalizer,
            ) {}

            public function denormalize(
                mixed $data,
                string $type,
                ?string $format = null,
                array $context = [],
            ): mixed {
                if ($type === BasketItem::class || \is_array($data) === false) {
                    return new BasketItem();
                }

                if (\array_key_exists('populatedValue', $data)) {
                    $context[AbstractItemNormalizer::OBJECT_TO_POPULATE] = $data['populatedValue'];
                }

                $context['deserialization_path'] = $data['path'] ?? 'mainItem';

                return $this->denormalizer->denormalize($data['mainItem'], BasketItem::class, $format, $context);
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

        return $denormalizer;
    }

    private function denormalizeJsonLdIdOfPopulatedValue(
        NestedResourceInputDenormalizer $denormalizer,
        object|array $populatedValue,
        string $iri,
    ): mixed {
        return $denormalizer->denormalize(
            [
                'mainItem' => [
                    '@id' => $iri,
                ],
                'populatedValue' => $populatedValue,
            ],
            Basket::class,
            'jsonld'
        );
    }
}
