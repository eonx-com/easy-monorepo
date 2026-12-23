<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Unit\Doctrine\Statement;

use Doctrine\DBAL\Driver\Exception;
use Doctrine\DBAL\ParameterType;
use EonX\EasySwoole\Doctrine\Client\PdoClient;
use EonX\EasySwoole\Doctrine\ClientConfig\PdoClientConfig;
use EonX\EasySwoole\Doctrine\Statement\DbalStatement;
use EonX\EasySwoole\Tests\Stub\Statement\ThrowingPdoStatementStub;
use EonX\EasySwoole\Tests\Unit\AbstractDatabaseServerTestCase;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

final class DbalStatementTest extends AbstractDatabaseServerTestCase
{
    /**
     * @see testExecuteUsesParameterType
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

    public function testBindValueConvertsError(): void
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $client->setAttribute(PDO::ATTR_STATEMENT_CLASS, [ThrowingPdoStatementStub::class]);
        $sut = new DbalStatement($client->prepare('SELECT ?'));
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Some statement error');

        $sut->bindValue(1, 'some-value', ParameterType::STRING);
    }

    public function testExecuteConvertsError(): void
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $sut = new DbalStatement($client->prepare('SELECT * FROM missing_table'));
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('missing_table');

        $sut->execute();
    }

    #[DataProvider('provideStreamParameterTypes')]
    public function testExecuteReadsStream(string $typeName): void
    {
        $stream = \fopen('data://text/plain,some-value', 'r');
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $sut = new DbalStatement($client->prepare('SELECT ? AS some_value'));
        /** @var \Doctrine\DBAL\ParameterType $parameterType */
        $parameterType = ParameterType::{$typeName};
        $sut->bindValue(1, $stream, $parameterType);

        $result = $sut->execute();

        self::assertSame('some-value', $result->fetchOne());
    }

    #[DataProvider('provideParameterTypes')]
    public function testExecuteUsesParameterType(string $typeName, mixed $value, mixed $expectedValue): void
    {
        $client = new PdoClient(new PdoClientConfig(self::getConnectionParams()));
        $sut = new DbalStatement($client->prepare('SELECT ? AS some_value'));
        /** @var \Doctrine\DBAL\ParameterType $parameterType */
        $parameterType = ParameterType::{$typeName};
        $sut->bindValue(1, $value, $parameterType);

        $result = $sut->execute();

        self::assertSame($expectedValue, $result->fetchOne());
    }
}
