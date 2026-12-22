<?php
declare(strict_types=1);

namespace EonX\EasyRepository\Tests\Unit\Repository;

use EonX\EasyRepository\Repository\DatabaseRepositoryInterface;
use EonX\EasyRepository\Tests\Stub\Entity\Item;
use EonX\EasyRepository\Tests\Unit\AbstractUnitTestCase;

abstract class AbstractDoctrineOrmTestCase extends AbstractUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::getEntityManager()
            ->getConnection()
            ->executeStatement(
                'CREATE TABLE items (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, title VARCHAR(255) NOT NULL)'
            );
    }

    /**
     * @return class-string<\EonX\EasyRepository\Repository\DatabaseRepositoryInterface>
     */
    abstract protected static function getRepositoryClass(): string;

    protected function getRepository(): DatabaseRepositoryInterface
    {
        return self::getService(static::getRepositoryClass());
    }

    /**
     * @return \EonX\EasyRepository\Tests\Stub\Entity\Item[]
     */
    protected function storeItems(string ...$titles): array
    {
        $items = \array_map(static fn(string $title): Item => new Item($title), $titles);

        foreach ($items as $item) {
            self::getEntityManager()
                ->persist($item);
        }

        self::getEntityManager()
            ->flush();

        return $items;
    }
}
