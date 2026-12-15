<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Unit\Common\Denormalizer;

use ApiPlatform\Metadata\IriConverterInterface;
use ApiPlatform\Metadata\Property\Factory\PropertyMetadataFactoryInterface;
use ApiPlatform\Metadata\ResourceClassResolverInterface;
use EonX\EasyApiPlatform\Common\Denormalizer\NestedResourceInputDenormalizer;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Unit\AbstractUnitTestCase;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Mapping\ClassDiscriminatorResolverInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class NestedResourceInputDenormalizerTest extends AbstractUnitTestCase
{
    public function testItFailsWhenIriIsNotDirectlyUnderCheckedObject(): void
    {
        $denormalizer = new NestedResourceInputDenormalizer(
            self::getService(IriConverterInterface::class),
            self::getService(PropertyMetadataFactoryInterface::class),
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
                if (\is_string($data)) {
                    return new BasketItem();
                }

                $context['deserialization_path'] = 'section.featuredItem';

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
            self::assertSame('section.featuredItem', $exception->getPath());
            self::assertSame(['array'], $exception->getExpectedTypes());
        }
    }
}
