<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Common\Paginator;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\CustomPaginator\ApiResource\Category;

final class CustomPaginatorTest extends AbstractApplicationTestCase
{
    public function testCustomPaginator(): void
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $entityManager->persist(new Category()->setTitle('Some category'));
        $entityManager->flush();

        $response = self::request('GET', '/categories');

        $responseData = self::getResponseData($response);
        self::assertSame(
            [
                'currentPage' => 1,
                'hasNextPage' => false,
                'hasPreviousPage' => false,
                'itemsPerPage' => 25,
                'totalItems' => 1,
                'totalPages' => 1,
            ],
            $responseData['pagination']
        );
    }

    public function testCustomPaginatorWhenPageIsInTheMiddle(): void
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        for ($number = 1; $number <= 10; $number++) {
            $entityManager->persist(new Category()->setTitle('Some category'));
        }
        $entityManager->flush();

        $response = self::request('GET', '/categories?page=2&perPage=3');

        $responseData = self::getResponseData($response);
        self::assertSame(
            [
                'currentPage' => 2,
                'hasNextPage' => true,
                'hasPreviousPage' => true,
                'itemsPerPage' => 3,
                'totalItems' => 10,
                'totalPages' => 4,
            ],
            $responseData['pagination']
        );
    }

    public function testDefaultPaginator(): void
    {
        self::setUpClient(['environment' => 'default_paginator']);
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $entityManager->persist(new Category()->setTitle('Some category'));
        $entityManager->flush();

        $response = self::request('GET', '/categories');

        $responseData = self::getResponseData($response);
        self::assertFalse(isset($responseData['pagination']));
    }
}
