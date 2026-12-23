<?php
declare(strict_types=1);

namespace EonX\EasyApiPlatform\Tests\Application\Common\StateProvider;

use Doctrine\ORM\EntityManagerInterface;
use EonX\EasyApiPlatform\Tests\Application\AbstractApplicationTestCase;
use EonX\EasyApiPlatform\Tests\Fixture\App\CustomPaginator\ApiResource\Category;

final class ReadStateProviderTest extends AbstractApplicationTestCase
{
    public function testItProvidesItemFromUri(): void
    {
        $this->initDatabase();
        $entityManager = self::getService(EntityManagerInterface::class);
        $entityManager->persist(new Category()->setTitle('First category'));
        $entityManager->persist(new Category()->setTitle('Second category'));
        $entityManager->flush();

        $response = self::request('GET', '/categories/2');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Second category', self::getResponseData($response)['title']);
    }
}
