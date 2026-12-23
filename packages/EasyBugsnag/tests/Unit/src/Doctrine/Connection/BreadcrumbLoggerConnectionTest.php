<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Doctrine\Connection;

use Bugsnag\Client;
use Composer\InstalledVersions;
use Doctrine\DBAL\Driver\Connection as ConnectionInterface;
use Doctrine\DBAL\Driver\PDO\Connection as PdoConnection;
use Doctrine\DBAL\Exception\TableNotFoundException;
use Doctrine\DBAL\ParameterType;
use EonX\EasyBugsnag\Common\Factory\ClientFactory;
use EonX\EasyBugsnag\Doctrine\Connection\BreadcrumbLoggerConnection;
use EonX\EasyBugsnag\Doctrine\Logger\QueryBreadcrumbLogger;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use EonX\EasyBugsnag\Tests\Unit\AbstractUnitTestCase;
use PDO;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class BreadcrumbLoggerConnectionTest extends AbstractUnitTestCase
{
    public function testItLogsFailedQuery(): void
    {
        self::bootKernel(['environment' => 'doctrine_dbal']);
        $connection = self::getEntityManager()->getConnection();

        try {
            $connection->executeQuery('SELECT * FROM some_missing_table');
            self::fail('The query must fail.');
        } catch (TableNotFoundException) {
            self::getService(Client::class)->notifyError('Some error', 'Some message');
        }

        self::assertSame(
            ['SELECT * FROM some_missing_table'],
            $this->getLoggedQueries($this->sendReport())
        );
    }

    #[RunInSeparateProcess]
    public function testItLogsQueriesWithDbal3(): void
    {
        $this->loadDbal3();
        $recorder = new RequestRecorder();
        $client = new ClientFactory()
            ->setConfigurators([])
            ->setHttpClient($recorder->createHttpClient())
            ->create('some-api-key');
        $connection = new BreadcrumbLoggerConnection(
            new PdoConnection(new PDO('sqlite::memory:')),
            new QueryBreadcrumbLogger($client, true),
            'some-connection'
        );

        $connection->beginTransaction();
        $connection->exec('CREATE TABLE some_table (name TEXT, id)');
        $this->insertRow($connection);
        $connection->commit();
        $connection->beginTransaction();
        $connection->exec('DELETE FROM some_table');
        $connection->rollBack();
        $rows = $connection->query('SELECT * FROM some_table')
            ->fetchAllAssociative();

        $client->notifyError('Some error', 'Some message');
        $client->flush();
        $report = $recorder->getReports()[0];
        self::assertSame([['name' => 'Some name', 'id' => 5]], $rows);
        self::assertSame([
            '"START TRANSACTION"',
            'CREATE TABLE some_table (name TEXT, id)',
            'INSERT INTO some_table VALUES (?, ?)',
            '"COMMIT"',
            '"START TRANSACTION"',
            'DELETE FROM some_table',
            '"ROLLBACK"',
            'SELECT * FROM some_table',
        ], $this->getLoggedQueries($report));
        $insertBreadcrumb = $report['breadcrumbs'][2];
        self::assertSame('SQL query | some-connection', $insertBreadcrumb['name']);
        self::assertSame('[1,2]', $insertBreadcrumb['metaData']['Params']);
        self::assertSame('[2,1]', $insertBreadcrumb['metaData']['Types']);
        self::assertSame('["Some name",5]', $insertBreadcrumb['metaData']['Values']);
    }

    public function testItLogsTransactions(): void
    {
        self::bootKernel(['environment' => 'doctrine_dbal']);
        $connection = self::getEntityManager()->getConnection();

        $connection->beginTransaction();
        $connection->executeStatement('CREATE TABLE some_table (id INTEGER)');
        $connection->commit();
        $connection->beginTransaction();
        $connection->rollBack();

        self::getService(Client::class)->notifyError('Some error', 'Some message');
        self::assertSame([
            '"START TRANSACTION"',
            'CREATE TABLE some_table (id INTEGER)',
            '"COMMIT"',
            '"START TRANSACTION"',
            '"ROLLBACK"',
        ], $this->getLoggedQueries($this->sendReport()));
    }

    /**
     * @return string[]
     */
    private function getLoggedQueries(array $report): array
    {
        return \array_column(\array_column($report['breadcrumbs'], 'metaData'), 'SQL');
    }

    private function insertRow(ConnectionInterface $connection): void
    {
        $statement = $connection->prepare('INSERT INTO some_table VALUES (?, ?)');
        $statement->bindValue(1, 'Some name', ParameterType::STRING);
        $statement->bindValue(2, 5, ParameterType::INTEGER);
        $statement->execute();
    }

    private function loadDbal3(): void
    {
        if (\version_compare((string) InstalledVersions::getVersion('doctrine/dbal'), '4.0.0', '>=')) {
            require __DIR__ . '/../../../../Fixture/dbal3/driver.stub';
        }
    }
}
