<?php
declare(strict_types=1);

namespace EonX\EasyDoctrine\Tests\Unit\SessionHandler;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Persistence\ManagerRegistry;
use EonX\EasyDoctrine\SessionHandler\OrmSessionHandler;
use EonX\EasyDoctrine\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class OrmSessionHandlerTest extends AbstractUnitTestCase
{
    /**
     * @see testGetTableNameReturnsTableOfPdoSessionHandlerByDefault
     */
    public static function provideOptionsWithoutTableName(): iterable
    {
        yield 'No options' => [
            'options' => null,
        ];

        yield 'Null table name' => [
            'options' => ['db_table' => null],
        ];
    }

    #[DataProvider('provideOptionsWithoutTableName')]
    public function testGetTableNameReturnsTableOfPdoSessionHandlerByDefault(?array $options): void
    {
        self::bootKernel();
        /** @var \Doctrine\Persistence\ManagerRegistry $managerRegistry */
        $managerRegistry = self::getService(ManagerRegistry::class);
        $sessionHandler = new OrmSessionHandler($managerRegistry, options: $options);

        $result = $sessionHandler->getTableName();

        self::assertSame('sessions', $result);
        self::assertTrue($sessionHandler->configureSchema(new Schema())->hasTable($result));
    }
}
