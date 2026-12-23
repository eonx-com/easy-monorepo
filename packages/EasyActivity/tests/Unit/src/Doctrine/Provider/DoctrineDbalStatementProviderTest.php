<?php
declare(strict_types=1);

namespace EonX\EasyActivity\Tests\Unit\Doctrine\Provider;

use EonX\EasyActivity\Doctrine\Provider\DoctrineDbalStatementProvider;
use EonX\EasyActivity\Tests\Unit\AbstractUnitTestCase;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

// @todo Remove when DoctrineDbalStatementProvider uses the schema editor API and the datetime_immutable type
#[IgnoreDeprecations(
    'Doctrine\\\\DBAL\\\\(Schema\\\\Schema::createTable|Schema\\\\Table::(addColumn|setPrimaryKey\(\))'
    . '|Types\\\\DateTimeType" type) is deprecated'
)]
final class DoctrineDbalStatementProviderTest extends AbstractUnitTestCase
{
    public function testMigrateStatementsCreateTable(): void
    {
        $connection = self::getEntityManager()->getConnection();
        $sut = new DoctrineDbalStatementProvider($connection, 'custom_activity_logs');

        foreach ($sut->migrateStatements() as $statement) {
            $connection->executeStatement($statement);
        }

        self::assertSame(
            [
                ['name' => 'id', 'type' => 'CHAR(36)', 'required' => 1, 'pk' => 1],
                ['name' => 'actor_type', 'type' => 'VARCHAR(255)', 'required' => 1, 'pk' => 0],
                ['name' => 'actor_id', 'type' => 'VARCHAR(255)', 'required' => 0, 'pk' => 0],
                ['name' => 'actor_name', 'type' => 'VARCHAR(255)', 'required' => 0, 'pk' => 0],
                ['name' => 'action', 'type' => 'VARCHAR(255)', 'required' => 1, 'pk' => 0],
                ['name' => 'subject_type', 'type' => 'VARCHAR(255)', 'required' => 1, 'pk' => 0],
                ['name' => 'subject_id', 'type' => 'VARCHAR(255)', 'required' => 1, 'pk' => 0],
                ['name' => 'subject_data', 'type' => 'CLOB', 'required' => 0, 'pk' => 0],
                ['name' => 'subject_old_data', 'type' => 'CLOB', 'required' => 0, 'pk' => 0],
                ['name' => 'created_at', 'type' => 'DATETIME', 'required' => 1, 'pk' => 0],
                ['name' => 'updated_at', 'type' => 'DATETIME', 'required' => 1, 'pk' => 0],
            ],
            $connection->fetchAllAssociative(
                'SELECT name, type, "notnull" AS required, pk FROM pragma_table_info(\'custom_activity_logs\')'
            )
        );
    }

    public function testRollbackStatementsDropTable(): void
    {
        $connection = self::getEntityManager()->getConnection();
        $sut = new DoctrineDbalStatementProvider($connection, 'custom_activity_logs');

        foreach ([...$sut->migrateStatements(), ...$sut->rollbackStatements()] as $statement) {
            $connection->executeStatement($statement);
        }

        self::assertSame(
            [],
            $connection->fetchFirstColumn("SELECT name FROM sqlite_master WHERE type = 'table'")
        );
    }
}
