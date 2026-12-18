<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\NestedResourceInput\DataTransferObject;

use Symfony\Component\Serializer\Attribute\DiscriminatorMap;
use Symfony\Component\Serializer\Attribute\Groups;

#[DiscriminatorMap(
    typeProperty: 'type',
    mapping: [
        'plain' => PlainBasketInput::class,
    ]
)]
abstract class DiscriminatedBasketInput
{
    #[Groups(['basket:write'])]
    public string $name = '';
}
