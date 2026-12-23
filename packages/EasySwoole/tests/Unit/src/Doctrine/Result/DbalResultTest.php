<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Result;

use Doctrine\DBAL\Driver\Exception;
use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Doctrine\Result\DbalResult;
use EonX\EasySwoole\Tests\Stub\Statement\ThrowingPdoStatementStub;
use EonX\EasySwoole\Tests\Unit\AbstractDatabaseServerTestCase;
use PDO;
use PDO\Mysql;
use PHPUnit\Framework\Attributes\DataProvider;

final class DbalResultTest extends AbstractDatabaseServerTestCase
{
    /**
     * @see testItConvertsErrors
     */
    public static function provideFailingMethods(): iterable
    {
        yield 'columnCount' => ['columnCount'];

        yield 'fetchAllNumeric' => ['fetchAllNumeric'];

        yield 'fetchNumeric' => ['fetchNumeric'];

        yield 'rowCount' => ['rowCount'];
    }

    /**
     * @see testItReturnsData
     */
    public static function provideMethods(): iterable
    {
        yield 'columnCount' => ['columnCount', 2];

        yield 'fetchAllAssociative' => [
            'fetchAllAssociative',
            [['id' => 1, 'name' => 'first'], ['id' => 2, 'name' => 'second']],
        ];

        yield 'fetchAllNumeric' => [
            'fetchAllNumeric',
            [[1, 'first'], [2, 'second']],
        ];

        yield 'fetchAssociative' => [
            'fetchAssociative',
            ['id' => 1, 'name' => 'first'],
        ];

        yield 'fetchFirstColumn' => ['fetchFirstColumn', [1, 2]];

        yield 'fetchNumeric' => ['fetchNumeric', [1, 'first']];

        yield 'fetchOne' => ['fetchOne', 1];

        yield 'rowCount' => ['rowCount', 2];
    }

    public function testFreeAllowsNextQueryWithoutBuffer(): void
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $client->setAttribute(Mysql::ATTR_USE_BUFFERED_QUERY, false);
        $sut = new DbalResult($client->query('SELECT 1 AS id UNION ALL SELECT 2'));
        $sut->fetchOne();

        $sut->free();

        self::assertSame(5, $client->query('SELECT 5')->fetchColumn());
    }

    #[DataProvider('provideFailingMethods')]
    public function testItConvertsErrors(string $method): void
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $client->setAttribute(PDO::ATTR_STATEMENT_CLASS, [ThrowingPdoStatementStub::class]);
        $sut = new DbalResult($client->query('SELECT 1'));
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Some statement error');

        $sut->{$method}();
    }

    #[DataProvider('provideMethods')]
    public function testItReturnsData(string $method, array|int $expectedResult): void
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $sut = new DbalResult(
            $client->query("SELECT 1 AS id, 'first' AS name UNION ALL SELECT 2, 'second' ORDER BY id")
        );

        $result = $sut->{$method}();

        self::assertSame($expectedResult, $result);
    }
}
