<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\ApiResource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\DataTransferObject\CategoryInputDto;
use EonX\EasyApiPlatform\Tests\Fixture\App\EasyErrorHandler\DataTransferObject\CategoryInputDtoWithConstructor;

#[ApiResource(
    operations: [
        new Get(
            uriTemplate: 'book-categories/{id}'
        ),
        new GetCollection(
            uriTemplate: 'book-categories'
        ),
        new Post(
            uriTemplate: 'book-categories'
        ),
        new Post(
            uriTemplate: 'book-categories-dto',
            input: CategoryInputDto::class
        ),
        new Post(
            uriTemplate: 'book-categories-dto-with-constructor',
            input: CategoryInputDtoWithConstructor::class
        ),
    ],
    openapi: false,
)]
final class Category
{
    #[ApiProperty(identifier: true)]
    public int $id;

    public string $name;

    public int $rank;
}
