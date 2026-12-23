<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\Bundle\CompilerPass;

use Doctrine\DBAL\Connection;
use EonX\EasyDoctrine\EntityEvent\EntityManager\WithEventsEntityManager;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionClass;

final class WithEventsEntityManagerCompilerPassTest extends AbstractUnitTestCase
{
    /**
     * @see testItMakesEntityManagerLazyByConfig
     */
    public static function provideLazyData(): iterable
    {
        yield 'Default' => [
            'environment' => 'test',
            'expectedIsLazy' => false,
        ];

        yield 'Enabled' => [
            'environment' => 'entity_manager_lazy',
            'expectedIsLazy' => true,
        ];
    }

    public function testItDecoratesEachEntityManager(): void
    {
        self::bootKernel(['environment' => 'orm_session_handler']);
        $managerRegistry = self::getManagerRegistry();

        $defaultEntityManager = $managerRegistry->getManager('default');
        $otherEntityManager = $managerRegistry->getManager('other');

        self::assertInstanceOf(WithEventsEntityManager::class, $defaultEntityManager);
        self::assertInstanceOf(WithEventsEntityManager::class, $otherEntityManager);
        self::assertNotSame($defaultEntityManager->getConnection(), $otherEntityManager->getConnection());
    }

    #[DataProvider('provideLazyData')]
    public function testItMakesEntityManagerLazyByConfig(string $environment, bool $expectedIsLazy): void
    {
        self::bootKernel(['environment' => $environment]);

        $entityManager = self::getEntityManager();

        $reflectionClass = new ReflectionClass($entityManager);
        self::assertSame($expectedIsLazy, $reflectionClass->isUninitializedLazyObject($entityManager));
        self::assertTrue($entityManager->isOpen());
    }

    public function testItSkipsConnectionWithoutEntityManager(): void
    {
        self::bootKernel(['environment' => 'migrations']);
        $managerRegistry = self::getManagerRegistry();

        self::assertInstanceOf(Connection::class, $managerRegistry->getConnection('other'));
        self::assertSame(['default', 'reporting'], \array_keys($managerRegistry->getManagerNames()));
        self::assertInstanceOf(WithEventsEntityManager::class, $managerRegistry->getManager('default'));
        self::assertInstanceOf(WithEventsEntityManager::class, $managerRegistry->getManager('reporting'));
    }
}
