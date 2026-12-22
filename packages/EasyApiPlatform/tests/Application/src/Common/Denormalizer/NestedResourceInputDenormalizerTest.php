<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Common\Denormalizer;

use Closure;
use Composer\InstalledVersions;
use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Basket;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\Currency;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\ItemReward;
use EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\ItemVoucher;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;

final class NestedResourceInputDenormalizerTest extends AbstractApplicationTestCase
{
    /**
     * @see testItSucceedsWhenInputClassCollectionPropertyHasNoWritableLink
     */
    public static function provideCollectionKey(): iterable
    {
        yield 'list key' => [
            'key' => 0,
        ];

        yield 'string key with dot' => [
            'key' => 'v1.0',
        ];

        yield 'string key with brackets' => [
            'key' => 'size[EU]',
        ];
    }

    /**
     * @see testItFailsWhenConstructorInputHasIri
     */
    public static function provideConstructorInputWithIri(): iterable
    {
        yield 'single property' => [
            'requestData' => static fn(string $iri): array => [
                'mainItem' => $iri,
            ],
            'violations' => [
                'mainItem' => ['This value should be of type array.'],
            ],
        ];
    }

    /**
     * @see testItSucceedsWhenReferencedResourceIsIgnored
     */
    public static function provideIgnoredResourceInput(): iterable
    {
        yield 'id in single property' => [
            'requestData' => static fn(BasketItem $item): array => [
                'mainItem' => [
                    'id' => $item->getId(),
                    'name' => 'Another item',
                ],
            ],
        ];

        yield 'IRI in collection' => [
            'requestData' => static fn(BasketItem $item): array => [
                'items' => ['/basket-items/' . $item->getId()],
            ],
        ];
    }

    /**
     * @see testItFailsWhenNestedInputObjectHasIri
     */
    public static function provideNestedInputObjectWithIri(): iterable
    {
        yield 'single nested object' => [
            'requestData' => static fn(string $iri): array => [
                'section' => [
                    'featuredItem' => $iri,
                ],
            ],
            'violations' => [
                'section.featuredItem' => ['This value should be of type array.'],
            ],
        ];

        yield 'identifier of resource in nested object' => [
            'requestData' => static fn(string $iri): array => [
                'section' => [
                    'featuredItem' => [
                        'id' => $iri,
                        'name' => 'Taken item',
                    ],
                ],
            ],
            'violations' => [
                'section.featuredItem.id' => ['This value should be of type null.'],
            ],
        ];

        yield 'list of nested objects' => [
            'requestData' => static fn(string $iri): array => [
                'sections' => [
                    [
                        'featuredItem' => $iri,
                    ],
                ],
            ],
            'violations' => [
                'sections[0].featuredItem' => ['This value should be of type array.'],
            ],
        ];

        yield 'nested object behind nested discriminator maps' => [
            'requestData' => static fn(string $iri): array => [
                'typedSection' => [
                    'featuredItem' => $iri,
                    'kind' => 'featured',
                    'sectionType' => 'grouped',
                ],
            ],
            'violations' => [
                'typedSection.featuredItem' => ['This value should be of type array.'],
            ],
        ];

        yield 'nested object behind interface with discriminator' => [
            'requestData' => static fn(string $iri): array => [
                'typedSection' => [
                    'featuredItem' => $iri,
                    'sectionType' => 'typed',
                ],
            ],
            'violations' => [
                'typedSection.featuredItem' => ['This value should be of type array.'],
            ],
        ];
    }

    /**
     * @see testItFailsWhenNestedInputReferencesExistingResource
     */
    public static function provideNestedInputWithExistingResource(): iterable
    {
        yield 'id in collection item' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'items' => [
                    [
                        'id' => $item->getId(),
                        'name' => 'Taken item',
                    ],
                ],
            ],
            'violations' => [
                'items[0].id' => ['This value should be of type null.'],
            ],
        ];

        yield 'id in single property' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'mainItem' => [
                    'id' => $item->getId(),
                    'name' => 'Taken item',
                ],
            ],
            'violations' => [
                'mainItem.id' => ['This value should be of type null.'],
            ],
        ];

        yield 'JSON-LD @id in collection item' => [
            'contentType' => 'application/ld+json',
            'requestData' => static fn(BasketItem $item): array => [
                'items' => [
                    [
                        '@id' => '/basket-items/' . $item->getId(),
                        'name' => 'Taken item',
                    ],
                ],
            ],
            'violations' => [
                'items[0].@id' => ['This value should be of type null.'],
            ],
        ];

        yield 'IRI in collection' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'items' => [
                    [
                        'name' => 'New item',
                    ],
                    '/basket-items/' . $item->getId(),
                ],
            ],
            'violations' => [
                'items[1]' => ['This value should be of type array.'],
            ],
        ];

        yield 'IRI in collection sent as object' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'items' => [
                    '1' => '/basket-items/' . $item->getId(),
                ],
            ],
            'violations' => [
                'items[1]' => ['This value should be of type array.'],
            ],
        ];

        yield 'IRI in property with serialized name before the property name' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'backup_item' => '/basket-items/' . $item->getId(),
                'backupItem' => [
                    'name' => 'Decoy item',
                ],
            ],
            'violations' => [
                'backup_item' => ['This value should be of type array.'],
            ],
        ];

        yield 'IRI in property with serialized name after the property name' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'backupItem' => [
                    'name' => 'Decoy item',
                ],
                'backup_item' => '/basket-items/' . $item->getId(),
            ],
            'violations' => [
                'backup_item' => ['This value should be of type array.'],
            ],
        ];

        yield 'IRI in property with serialized name' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'backup_item' => '/basket-items/' . $item->getId(),
            ],
            'violations' => [
                'backup_item' => ['This value should be of type array.'],
            ],
        ];

        yield 'IRI in single property' => [
            'contentType' => 'application/json',
            'requestData' => static fn(BasketItem $item): array => [
                'mainItem' => '/basket-items/' . $item->getId(),
            ],
            'violations' => [
                'mainItem' => ['This value should be of type array.'],
            ],
        ];
    }

    /**
     * @see testItFailsWithIdOfPopulatedRecordWhenApiPlatformLoadsItByIdentifier
     */
    public static function providePopulatedRecordLoadedByIdentifier(): iterable
    {
        yield 'JSON-LD @id of populated collection item' => [
            'contentType' => 'application/ld+json',
            'requestData' => static fn(BasketItem $item): array => [
                'items' => [
                    [
                        '@id' => '/basket-items/' . $item->getId(),
                        'name' => 'Renamed item',
                    ],
                ],
            ],
            'violationPath' => 'items[0].@id',
        ];

        yield 'JSON-LD @id of populated nested resource' => [
            'contentType' => 'application/ld+json',
            'requestData' => static fn(BasketItem $item): array => [
                'mainItem' => [
                    '@id' => '/basket-items/' . $item->getId(),
                    'name' => 'Renamed item',
                ],
            ],
            'violationPath' => 'mainItem.@id',
        ];

        yield 'id of populated nested resource' => [
            'contentType' => 'application/merge-patch+json',
            'requestData' => static fn(BasketItem $item): array => [
                'mainItem' => [
                    'id' => $item->getId(),
                    'name' => 'Renamed item',
                ],
            ],
            'violationPath' => 'mainItem.id',
        ];
    }

    /**
     * @see testItFailsWhenRelationTypedByResourceInterfaceHasIdentifier
     */
    public static function provideRelationTypedByResourceInterfaceWithIdentifier(): iterable
    {
        yield 'id' => [
            'contentType' => 'application/json',
            'requestData' => static fn(string $iri): array => [
                'itemReference' => [
                    'id' => $iri,
                    'name' => 'Taken item',
                ],
            ],
            'violations' => [
                'itemReference.id' => ['This value should be of type null.'],
            ],
        ];

        yield 'JSON-LD @id' => [
            'contentType' => 'application/ld+json',
            'requestData' => static fn(string $iri): array => [
                'itemReference' => [
                    '@id' => $iri,
                    'name' => 'Taken item',
                ],
            ],
            'violations' => [
                'itemReference.@id' => ['This value should be of type null.'],
            ],
        ];
    }

    /**
     * @param \Closure(string): array $requestData
     */
    #[DataProvider('provideConstructorInputWithIri')]
    public function testItFailsWhenConstructorInputHasIri(Closure $requestData, array $violations): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-constructor-input', [
            'json' => [
                'name' => 'Basket from constructor input',
            ] + $requestData('/basket-items/' . $anotherItem->getId()),
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame($violations, self::getResponseData($response)['custom_violations']);
    }

    public function testItFailsWhenDiscriminatedClassPropertyHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/rewards', [
            'json' => [
                'item' => '/basket-items/' . $anotherItem->getId(),
                'type' => 'item',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenDiscriminatedInputClassKeyIsConvertedByNameConverter(): void
    {
        self::setUpClient(['environment' => 'api_platform_snake_case_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-discriminated-input', [
            'json' => [
                'main_item' => '/basket-items/' . $anotherItem->getId(),
                'name' => 'Basket from input',
                'type' => 'plain',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['main_item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenDiscriminatorTypeKeysDisagree(): void
    {
        self::setUpClient(['environment' => 'api_platform_snake_case_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'typed_section' => [
                    'highlighted_item' => '/basket-items/' . $anotherItem->getId(),
                    'kind' => 'featured',
                    'section_type' => 'grouped',
                    'sectionType' => 'typed',
                ],
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['typed_section.highlighted_item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenInputClassCollectionPropertyHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'extraItems' => ['/basket-items/' . $anotherItem->getId()],
                'name' => 'Basket from input',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['extraItems[0]' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenInputClassPropertyHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'mainItem' => '/basket-items/' . $anotherItem->getId(),
                'name' => 'Basket from input',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['mainItem' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenIriOfMissingRecordIsNotLoaded(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets', [
            'json' => [
                'mainItem' => '/basket-items/' . ($anotherItem->getId() + 1000),
                'name' => 'My basket',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['mainItem' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenJsonLdIdDiffersFromPopulatedNestedResource(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasketWithMainItem();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PATCH', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                'mainItem' => [
                    '@id' => '/basket-items/' . $anotherItem->getId(),
                    'name' => 'Taken item',
                ],
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['mainItem.@id' => ['This value should be of type null.']],
            self::getResponseData($response)['custom_violations']
        );
        self::assertAnotherItemIsUnchanged($anotherBasket, $anotherItem);
    }

    public function testItFailsWhenJsonLdIdIsNotItemOfPopulatedCollection(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PATCH', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                'items' => [
                    [
                        '@id' => '/basket-items/' . $anotherItem->getId(),
                        'name' => 'Taken item',
                    ],
                ],
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['items[0].@id' => ['This value should be of type null.']],
            self::getResponseData($response)['custom_violations']
        );
        self::assertAnotherItemIsUnchanged($anotherBasket, $anotherItem);
    }

    /**
     * @param \Closure(string): array $requestData
     */
    #[DataProvider('provideNestedInputObjectWithIri')]
    public function testItFailsWhenNestedInputObjectHasIri(Closure $requestData, array $violations): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
            ] + $requestData('/basket-items/' . $anotherItem->getId()),
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame($violations, self::getResponseData($response)['custom_violations']);
    }

    public function testItFailsWhenNestedInputObjectKeyIsConvertedByNameConverter(): void
    {
        self::setUpClient(['environment' => 'api_platform_snake_case_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'section' => [
                    'featured_item' => '/basket-items/' . $anotherItem->getId(),
                ],
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['section.featured_item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    /**
     * @param \Closure(\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem): array $requestData
     */
    #[DataProvider('provideNestedInputWithExistingResource')]
    public function testItFailsWhenNestedInputReferencesExistingResource(
        string $contentType,
        Closure $requestData,
        array $violations,
    ): void {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets', [
            'headers' => [
                'content-type' => $contentType,
            ],
            'json' => [
                'name' => 'My basket',
                ...$requestData($anotherItem),
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame($violations, self::getResponseData($response)['custom_violations']);
        self::assertAnotherItemIsUnchanged($anotherBasket, $anotherItem);
    }

    public function testItFailsWhenPatchedResourceSubclassPropertyHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $reward = new ItemReward();
        $entityManager->persist($reward);
        $entityManager->flush();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PATCH', '/rewards/' . $reward->getId(), [
            'headers' => [
                'content-type' => 'application/merge-patch+json',
            ],
            'json' => [
                'item' => '/basket-items/' . $anotherItem->getId(),
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenPatchedResourceSubclassPropertyHasIriAndOtherType(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $reward = new ItemReward();
        $entityManager->persist($reward);
        $entityManager->flush();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PATCH', '/rewards/' . $reward->getId(), [
            'headers' => [
                'content-type' => 'application/merge-patch+json',
            ],
            'json' => [
                'item' => '/basket-items/' . $anotherItem->getId(),
                'type' => 'points',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenPatchedResourceSubclassWithoutSerializerMapPropertyHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $voucher = new ItemVoucher();
        $entityManager->persist($voucher);
        $entityManager->flush();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PATCH', '/vouchers/' . $voucher->getId(), [
            'headers' => [
                'content-type' => 'application/merge-patch+json',
            ],
            'json' => [
                'item' => '/basket-items/' . $anotherItem->getId(),
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenPropertyContextGroupsGiveWritableLink(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $currency = new Currency()
            ->setCode('AUD');
        $entityManager->persist($currency);
        $entityManager->flush();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'contextCurrency' => '/currencies/' . $currency->getId(),
                'name' => 'Basket from input',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['contextCurrency' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenPropertyWithSerializedPathHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'relations' => [
                    'primaryItem' => '/basket-items/' . $anotherItem->getId(),
                ],
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['primaryItem' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenPutHasNestedIdOfAnotherResource(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PUT', '/baskets/' . $basket->getId(), [
            'json' => [
                'mainItem' => [
                    'id' => $anotherItem->getId(),
                    'name' => 'Taken item',
                ],
                'name' => 'My basket',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['mainItem.id' => ['This value should be of type null.']],
            self::getResponseData($response)['custom_violations']
        );
        self::assertAnotherItemIsUnchanged($anotherBasket, $anotherItem);
    }

    public function testItFailsWhenPutResourceSubclassPropertyHasIri(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $reward = new ItemReward();
        $entityManager->persist($reward);
        $entityManager->flush();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PUT', '/rewards/' . $reward->getId(), [
            'json' => [
                'id' => $reward->getId(),
                'item' => '/basket-items/' . $anotherItem->getId(),
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenPutResourceSubclassPropertyHasIriAndOtherType(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $reward = new ItemReward();
        $entityManager->persist($reward);
        $entityManager->flush();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('PUT', '/rewards/' . $reward->getId(), [
            'json' => [
                'id' => $reward->getId(),
                'item' => '/basket-items/' . $anotherItem->getId(),
                'type' => 'points',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    /**
     * @param \Closure(string): array $requestData
     */
    #[DataProvider('provideRelationTypedByResourceInterfaceWithIdentifier')]
    public function testItFailsWhenRelationTypedByResourceInterfaceHasIdentifier(
        string $contentType,
        Closure $requestData,
        array $violations,
    ): void {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'headers' => [
                'content-type' => $contentType,
            ],
            'json' => [
                'name' => 'Basket from input',
                ...$requestData('/basket-items/' . $anotherItem->getId()),
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame($violations, self::getResponseData($response)['custom_violations']);
        self::assertAnotherItemIsUnchanged($anotherBasket, $anotherItem);
    }

    public function testItFailsWhenSiblingDiscriminatedClassHasWritableLinkWithSameName(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/rewards', [
            'json' => [
                'item' => '/basket-items/' . $anotherItem->getId(),
                'points' => 10,
                'type' => 'points',
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['item' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenUnionCollectionPropertyHasIriOfNotIgnoredResource(): void
    {
        self::setUpClient(['environment' => 'ignore_resources_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $currency = new Currency()
            ->setCode('AUD');
        $entityManager->persist($currency);
        $entityManager->flush();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'references' => ['/currencies/' . $currency->getId()],
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['references[0]' => ['This value should be of type array.']],
            self::getResponseData($response)['custom_violations']
        );
    }

    public function testItFailsWhenUnionPropertyHasIriOfNotIgnoredResource(): void
    {
        self::setUpClient(['environment' => 'ignore_resources_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $currency = new Currency()
            ->setCode('AUD');
        $entityManager->persist($currency);
        $entityManager->flush();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'reference' => '/currencies/' . $currency->getId(),
            ],
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            ['reference' => [\sprintf('Invalid IRI "/currencies/%d".', $currency->getId())]],
            self::getResponseData($response)['custom_violations']
        );
    }

    /**
     * @param \Closure(\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem): array $requestData
     */
    #[DataProvider('providePopulatedRecordLoadedByIdentifier')]
    public function testItFailsWithIdOfPopulatedRecordWhenApiPlatformLoadsItByIdentifier(
        string $contentType,
        Closure $requestData,
        string $violationPath,
    ): void {
        if (self::isNestedRecordLoadedById() === false) {
            self::markTestSkipped('API Platform populates the nested record.');
        }

        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasketWithMainItem();
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $mainItem */
        $mainItem = $basket->getMainItem();

        $response = self::request('PATCH', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => $contentType,
            ],
            'json' => $requestData($mainItem),
        ]);

        self::assertSame(400, $response->getStatusCode());
        self::assertSame(
            [$violationPath => ['This value should be of type null.']],
            self::getResponseData($response)['custom_violations']
        );
        $basketResponse = self::requestInNewEntityManagerState('GET', '/baskets/' . $basket->getId());
        self::assertSame('Main item', self::getResponseData($basketResponse)['mainItem']['name']);
    }

    public function testItLeavesRootIdOnPutToApiPlatform(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');
        $anotherBasket = $this->createBasket('Another basket', 'Another item');

        $response = self::request('PUT', '/baskets/' . $basket->getId(), [
            'json' => [
                'id' => $anotherBasket->getId(),
                'name' => 'Taken basket',
            ],
        ]);

        self::assertSame(500, $response->getStatusCode());
        $anotherBasketResponse = self::requestInNewEntityManagerState('GET', '/baskets/' . $anotherBasket->getId());
        self::assertSame('Another basket', self::getResponseData($anotherBasketResponse)['name']);
        self::assertSame(
            'My basket',
            self::getResponseData(self::requestInNewEntityManagerState('GET', '/baskets/' . $basket->getId()))['name']
        );
    }

    public function testItSucceedsWhenDisabled(): void
    {
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets', [
            'json' => [
                'mainItem' => '/basket-items/' . $anotherItem->getId(),
                'name' => 'My basket',
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame($anotherItem->getId(), self::getResponseData($response)['mainItem']['id']);
    }

    #[DataProvider('provideCollectionKey')]
    public function testItSucceedsWhenInputClassCollectionPropertyHasNoWritableLink(int|string $key): void
    {
        if (\version_compare((string) InstalledVersions::getVersion('api-platform/metadata'), '5.0.0', '<')) {
            self::markTestSkipped('API Platform 4.4 sets "writableLink" to true on collections of input classes.');
        }

        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'linkedItems' => [
                    $key => '/basket-items/' . $anotherItem->getId(),
                ],
                'name' => 'Basket from input',
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
    }

    public function testItSucceedsWhenInputResourceHasRootJsonLdId(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');

        $response = self::request('PUT', '/baskets/' . $basket->getId() . '/rename', [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                '@id' => 'http://localhost/baskets/' . $basket->getId(),
                'name' => 'Renamed basket',
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Renamed basket', self::getResponseData($response)['name']);
    }

    public function testItSucceedsWhenIriReferencesIgnoredImplementationOfInterface(): void
    {
        self::setUpClient(['environment' => 'ignore_resources_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'itemReference' => '/basket-items/' . $anotherItem->getId(),
                'name' => 'Basket from input',
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Basket from input', self::getResponseData($response)['name']);
    }

    public function testItSucceedsWhenNestedInputObjectCollectionPropertyHasNoWritableLink(): void
    {
        if (\version_compare((string) InstalledVersions::getVersion('api-platform/metadata'), '5.0.0', '<')) {
            self::markTestSkipped('API Platform 4.4 sets "writableLink" to true on collections of input classes.');
        }

        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $currency = new Currency()
            ->setCode('AUD');
        $entityManager->persist($currency);
        $entityManager->flush();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'section' => [
                    'currencies' => ['/currencies/' . $currency->getId()],
                ],
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
    }

    public function testItSucceedsWhenNestedInputObjectHasPlainIriReference(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $currency = new Currency()
            ->setCode('AUD');
        $entityManager->persist($currency);
        $entityManager->flush();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'section' => [
                    'currency' => '/currencies/' . $currency->getId(),
                    'title' => 'Section',
                ],
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
    }

    public function testItSucceedsWhenPropertyContextGroupsGiveNoWritableLink(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets/from-input', [
            'json' => [
                'name' => 'Basket from input',
                'narrowedItem' => '/basket-items/' . $anotherItem->getId(),
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('Basket from input', self::getResponseData($response)['name']);
    }

    /**
     * @param \Closure(\EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem): array $requestData
     */
    #[DataProvider('provideIgnoredResourceInput')]
    public function testItSucceedsWhenReferencedResourceIsIgnored(Closure $requestData): void
    {
        self::setUpClient(['environment' => 'ignore_resources_in_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $anotherBasket = $this->createBasket('Another basket', 'Another item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $anotherItem */
        $anotherItem = $anotherBasket->getItems()
            ->first();

        $response = self::request('POST', '/baskets', [
            'json' => [
                'name' => 'My basket',
                ...$requestData($anotherItem),
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
    }

    public function testItSucceedsWithIdOfPutResource(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');

        $response = self::request('PUT', '/baskets/' . $basket->getId(), [
            'json' => [
                'id' => $basket->getId(),
                'name' => 'Renamed basket',
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Renamed basket', self::getResponseData($response)['name']);
    }

    public function testItSucceedsWithJsonLdIdOfPopulatedCollectionItem(): void
    {
        if (self::isNestedRecordLoadedById()) {
            self::markTestSkipped('API Platform loads the nested record by its identifier instead of populating it.');
        }

        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $item */
        $item = $basket->getItems()
            ->first();

        $response = self::request('PATCH', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                'items' => [
                    [
                        '@id' => '/basket-items/' . $item->getId(),
                        'name' => 'Renamed item',
                    ],
                ],
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            [
                [
                    'id' => $item->getId(),
                    'name' => 'Renamed item',
                ],
            ],
            self::getResponseData($response)['items']
        );
    }

    public function testItSucceedsWithJsonLdIdOfPopulatedNestedResource(): void
    {
        if (self::isNestedRecordLoadedById()) {
            self::markTestSkipped('API Platform loads the nested record by its identifier instead of populating it.');
        }

        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasketWithMainItem();
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $mainItem */
        $mainItem = $basket->getMainItem();

        $response = self::request('PATCH', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                'mainItem' => [
                    '@id' => '/basket-items/' . $mainItem->getId(),
                    'name' => 'Renamed item',
                ],
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            [
                'id' => $mainItem->getId(),
                'name' => 'Renamed item',
            ],
            self::getResponseData($response)['mainItem']
        );
    }

    public function testItSucceedsWithJsonLdIdOfPutResource(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasket('My basket', 'My item');

        $response = self::request('PUT', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                '@id' => '/baskets/' . $basket->getId(),
                'name' => 'Renamed basket',
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Renamed basket', self::getResponseData($response)['name']);
    }

    public function testItSucceedsWithNestedIdWhenApiPlatformPopulatesNestedResource(): void
    {
        if (self::isNestedRecordLoadedById()) {
            self::markTestSkipped('API Platform loads the nested record by its identifier instead of populating it.');
        }

        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $basket = $this->createBasketWithMainItem();
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $mainItem */
        $mainItem = $basket->getMainItem();

        $response = self::request('PATCH', '/baskets/' . $basket->getId(), [
            'headers' => [
                'content-type' => 'application/merge-patch+json',
            ],
            'json' => [
                'mainItem' => [
                    'id' => $mainItem->getId(),
                    'name' => 'Renamed item',
                ],
            ],
        ]);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(
            [
                'id' => $mainItem->getId(),
                'name' => 'Renamed item',
            ],
            self::getResponseData($response)['mainItem']
        );
    }

    public function testItSucceedsWithNewNestedResourceInJsonLd(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();

        $response = self::request('POST', '/baskets', [
            'headers' => [
                'content-type' => 'application/ld+json',
            ],
            'json' => [
                'mainItem' => [
                    'name' => 'New main item',
                ],
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('New main item', self::getResponseData($response)['mainItem']['name']);
    }

    public function testItSucceedsWithNewNestedResourcesAndPlainIriReference(): void
    {
        self::setUpClient(['environment' => 'enable_reject_existing_resources_in_nested_input']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $currency = new Currency()
            ->setCode('AUD');
        $entityManager->persist($currency);
        $entityManager->flush();

        $response = self::request('POST', '/baskets', [
            'json' => [
                'currency' => '/currencies/' . $currency->getId(),
                'items' => [
                    [
                        'name' => 'New item',
                    ],
                ],
                'mainItem' => [
                    'name' => 'New main item',
                ],
                'name' => 'My basket',
            ],
        ]);

        self::assertSame(201, $response->getStatusCode());
        $responseData = self::getResponseData($response);
        self::assertSame('/currencies/' . $currency->getId(), $responseData['currency']);
        self::assertSame('New item', $responseData['items'][0]['name']);
        self::assertSame('New main item', $responseData['mainItem']['name']);
    }

    private static function assertAnotherItemIsUnchanged(Basket $anotherBasket, BasketItem $anotherItem): void
    {
        $response = self::requestInNewEntityManagerState('GET', '/basket-items/' . $anotherItem->getId());

        self::assertSame(200, $response->getStatusCode());
        $responseData = self::getResponseData($response);
        self::assertSame('Another item', $responseData['name']);
        self::assertSame('/baskets/' . $anotherBasket->getId(), $responseData['basket']);
    }

    private static function isNestedRecordLoadedById(): bool
    {
        return \version_compare((string) InstalledVersions::getVersion('api-platform/metadata'), '5.0.0', '<')
            && \in_array(InstalledVersions::getVersion('symfony/serializer'), ['7.4.24.0', '8.1.12.0'], true);
    }

    private static function requestInNewEntityManagerState(string $method, string $url): Response
    {
        self::$client->disableReboot();
        self::getService(EntityManagerInterface::class)->clear();

        return self::request($method, $url);
    }

    private function createBasket(string $name, string $itemName): Basket
    {
        $entityManager = self::getService(EntityManagerInterface::class);
        $basket = new Basket()
            ->setName($name)
            ->addItem(new BasketItem()->setName($itemName));
        $entityManager->persist($basket);
        $entityManager->flush();

        return $basket;
    }

    private function createBasketWithMainItem(): Basket
    {
        $entityManager = self::getService(EntityManagerInterface::class);
        $basket = $this->createBasket('My basket', 'Main item');
        /** @var \EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\ApiResource\BasketItem $mainItem */
        $mainItem = $basket->getItems()
            ->first();
        $basket->setMainItem($mainItem);
        $entityManager->flush();

        return $basket;
    }
}
