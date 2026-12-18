<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use Symfony\Component\Serializer\Attribute\DiscriminatorMap;

#[DiscriminatorMap(
    typeProperty: 'kind',
    mapping: [
        'featured' => FeaturedBasketSectionInput::class,
    ]
)]
interface GroupedBasketSectionInterface {}
