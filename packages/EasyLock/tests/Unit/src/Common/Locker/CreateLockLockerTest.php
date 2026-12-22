<?php
declare(strict_types=1);

namespace EonX\EasyLock\Tests\Unit\Common\Locker;

use EonX\EasyLock\Common\Locker\Locker;
use EonX\EasyLock\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\DoctrineDbalStore;

final class CreateLockLockerTest extends AbstractUnitTestCase
{
    /**
     * @see testCreateLockUsesTtl
     */
    public static function provideTtls(): iterable
    {
        yield 'default' => [null, 300.0];

        yield 'custom' => [120.0, 120.0];
    }

    #[DataProvider('provideTtls')]
    public function testCreateLockUsesTtl(?float $ttl, float $expectedTtl): void
    {
        /** @var \Doctrine\DBAL\Connection $connection */
        $connection = self::getService('doctrine.dbal.default_connection');
        $sut = new Locker(new LockFactory(new DoctrineDbalStore($connection, initialTtl: 60)));
        $lock = $sut->createLock('some-resource', $ttl);

        $lock->acquire();

        self::assertEqualsWithDelta($expectedTtl, $lock->getRemainingLifetime(), 10.0);
    }
}
