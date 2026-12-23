<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;

#[ApiResource(
    operations: [
        new GetCollection(
            uriTemplate: 'printing-houses/{printingHouseId}/chapters',
            uriVariables: [
                'printingHouseId' => new Link(fromClass: PrintingHouse::class),
            ]
        ),
    ],
    openapi: false,
)]
final class Chapter
{
    #[ApiProperty(identifier: true)]
    public int $id;
}
