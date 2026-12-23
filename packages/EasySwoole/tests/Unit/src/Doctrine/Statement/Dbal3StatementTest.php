<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Statement;

use Doctrine\DBAL\Driver\Exception;
use Doctrine\DBAL\ParameterType;
use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Doctrine\Statement\Dbal3Statement;
use EonX\EasySwoole\Doctrine\Statement\DbalStatement;
use EonX\EasySwoole\Tests\Stub\Statement\ThrowingPdoStatementStub;
use EonX\EasySwoole\Tests\Unit\AbstractDbal3TestCase;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class Dbal3StatementTest extends AbstractDbal3TestCase
{
    /**
     * @see testBindConvertsError
     */
    public static function provideBindMethods(): iterable
    {
        yield 'bindParam' => ['bindParam'];

        yield 'bindValue' => ['bindValue'];
    }

    /**
     * @see testItExecutesWithBoundValue
     */
    public static function provideParameterTypes(): iterable
    {
        yield 'ASCII string' => ['ASCII', 'some-value', 'some-value'];

        yield 'boolean' => ['BOOLEAN', true, 1];

        yield 'integer' => ['INTEGER', 5, 5];

        yield 'null' => ['NULL', null, null];

        yield 'string' => ['STRING', '5', '5'];
    }

    /**
     * @see testExecuteReadsStream
     */
    public static function provideStreamParameterTypes(): iterable
    {
        yield 'binary' => ['BINARY'];

        yield 'large object' => ['LARGE_OBJECT'];
    }

    #[DataProvider('provideBindMethods')]
    #[RunInSeparateProcess]
    public function testBindConvertsError(string $method): void
    {
        self::loadDbal3();
        $value = 'some-value';
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $client->setAttribute(PDO::ATTR_STATEMENT_CLASS, [ThrowingPdoStatementStub::class]);
        $sut = new Dbal3Statement($client->prepare('SELECT ?'));
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Some statement error');

        $method === 'bindParam' ? $sut->bindParam(1, $value) : $sut->bindValue(1, $value);
    }

    #[RunInSeparateProcess]
    public function testExecuteConvertsError(): void
    {
        self::loadDbal3();
        $sut = self::prepare('SELECT * FROM missing_table');
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('missing_table');

        $sut->execute();
    }

    #[DataProvider('provideStreamParameterTypes')]
    #[RunInSeparateProcess]
    public function testExecuteReadsStream(string $typeName): void
    {
        self::loadDbal3();
        $stream = \fopen('data://text/plain,some-value', 'r');
        $sut = self::prepare('SELECT ? AS some_value');
        $sut->bindValue(1, $stream, ParameterType::{$typeName});

        $result = $sut->execute();

        self::assertSame('some-value', $result->fetchOne());
    }

    #[RunInSeparateProcess]
    public function testItExecutesWithBoundParam(): void
    {
        self::loadDbal3();
        $value = 'some-value';
        $sut = self::prepare('SELECT ? AS some_value');
        $sut->bindParam(1, $value);
        $value = 'other-value';

        $result = $sut->execute();

        self::assertSame('other-value', $result->fetchOne());
    }

    #[DataProvider('provideParameterTypes')]
    #[RunInSeparateProcess]
    public function testItExecutesWithBoundValue(string $typeName, mixed $value, mixed $expectedValue): void
    {
        self::loadDbal3();
        $sut = self::prepare('SELECT ? AS some_value');
        $sut->bindValue(1, $value, ParameterType::{$typeName});

        $result = $sut->execute();

        self::assertSame($expectedValue, $result->fetchOne());
    }

    #[RunInSeparateProcess]
    public function testItExecutesWithParams(): void
    {
        self::loadDbal3();

        $result = self::prepare('SELECT ? AS some_value')->execute(['param-value']);

        self::assertSame('param-value', $result->fetchOne());
    }

    #[RunInSeparateProcess]
    public function testItExecutesWithUnknownParameterType(): void
    {
        self::loadDbal3();
        $sut = self::prepare('SELECT ? AS some_value');
        $sut->bindValue(1, 5, 1000);

        $result = $sut->execute();

        self::assertSame('5', $result->fetchOne());
    }

    #[RunInSeparateProcess]
    public function testItReplacesDbalStatement(): void
    {
        self::loadDbal3();
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));

        $statement = new DbalStatement($client->prepare('SELECT 1'));

        self::assertSame(Dbal3Statement::class, $statement::class);
    }

    private static function prepare(string $sql): Dbal3Statement
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));

        return new Dbal3Statement($client->prepare($sql));
    }
}
