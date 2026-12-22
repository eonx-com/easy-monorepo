<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Unit\Doctrine\Clearer;

use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyAsync\Doctrine\Clearer\ManagersClearer;
use EonX\EasyAsync\Tests\Fixture\App\Entity\SomeEntity;
use EonX\EasyAsync\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @see packages/EasyAsync/tests/Fixture/app/config/packages/two_managers
 */
final class ManagersClearerTest extends AbstractUnitTestCase
{
    /**
     * @see testClear
     */
    public static function provideClearData(): iterable
    {
        yield 'All managers by default' => [
            'managers' => null,
            'isDefaultManagerCleared' => true,
        ];

        yield 'Only given managers' => [
            'managers' => ['other'],
            'isDefaultManagerCleared' => false,
        ];
    }

    #[DataProvider('provideClearData')]
    public function testClear(?array $managers, bool $isDefaultManagerCleared): void
    {
        self::bootKernel(['environment' => 'two_managers']);
        $registry = self::getService(ManagerRegistry::class);
        $entity = new SomeEntity();
        $registry->getManager('default')
            ->persist($entity);
        $registry->getManager('other')
            ->persist($entity);
        $sut = self::getService(ManagersClearer::class);

        $sut->clear($managers);

        self::assertSame($isDefaultManagerCleared, $registry->getManager('default')->contains($entity) === false);
        self::assertFalse($registry->getManager('other')->contains($entity));
    }
}
