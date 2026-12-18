<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use Symfony\Component\Serializer\Attribute\DiscriminatorMap;

#[DiscriminatorMap(
    typeProperty: 'sectionType',
    mapping: [
        'grouped' => GroupedBasketSectionInterface::class,
        'typed' => TypedBasketSectionInput::class,
    ]
)]
interface BasketSectionInterface {}
