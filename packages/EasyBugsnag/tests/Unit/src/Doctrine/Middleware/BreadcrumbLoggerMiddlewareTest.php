<?php
declare(strict_types=1);

namespace EonX\EasyBugsnag\Tests\Unit\Doctrine\Middleware;

use Bugsnag\Client;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\ParameterType;
use EonX\EasyBugsnag\Common\Factory\ClientFactory;
use EonX\EasyBugsnag\Doctrine\Logger\QueryBreadcrumbLogger;
use EonX\EasyBugsnag\Doctrine\Middleware\BreadcrumbLoggerMiddleware;
use EonX\EasyBugsnag\Tests\Fixture\App\Recorder\RequestRecorder;
use PHPUnit\Framework\TestCase;

final class BreadcrumbLoggerMiddlewareTest extends TestCase
{
    public function testEachExecutionOfStatementIsLoggedWithItsOwnValueAndTime(): void
    {
        $recorder = new RequestRecorder();
        $client = $this->createClient($recorder);
        $statement = $this->createConnection($client)
            ->prepare(
                'WITH RECURSIVE counter(x) AS (SELECT 1 UNION ALL SELECT x + 1 FROM counter WHERE x < ?)'
                . ' SELECT MAX(x) FROM counter'
            );

        $statement->bindValue(1, 100_000, ParameterType::INTEGER);
        $statement->executeQuery();
        $statement->bindValue(1, 1, ParameterType::INTEGER);
        $statement->executeQuery();

        [$slowQuery, $fastQuery] = \array_column($this->getBreadcrumbs($client, $recorder), 'metaData');
        self::assertSame('[100000]', $slowQuery['Values']);
        self::assertSame('[1]', $slowQuery['Params']);
        self::assertSame('[1]', $fastQuery['Values']);
        self::assertGreaterThan(1.0, (float) $slowQuery['Time (ms)']);
        self::assertLessThan((float) $slowQuery['Time (ms)'], (float) $fastQuery['Time (ms)']);
    }

    public function testQueriesAreLoggedWithConnectionName(): void
    {
        $recorder = new RequestRecorder();
        $client = $this->createClient($recorder);
        $connection = $this->createConnection($client);

        $connection->executeQuery('SELECT 1');
        $connection->executeQuery('SELECT ?', [1]);

        self::assertSame(
            ['SQL query | some-connection', 'SQL query | some-connection'],
            \array_column($this->getBreadcrumbs($client, $recorder), 'name')
        );
    }

    private function createClient(RequestRecorder $recorder): Client
    {
        return new ClientFactory()
            ->setConfigurators([])
            ->setHttpClient($recorder->createHttpClient())
            ->create('some-api-key');
    }

    private function createConnection(Client $client): Connection
    {
        $middleware = new BreadcrumbLoggerMiddleware(new QueryBreadcrumbLogger($client, true));
        $middleware->setConnectionName('some-connection');

        return DriverManager::getConnection(
            [
                'driver' => 'pdo_sqlite',
                'memory' => true,
            ],
            new Configuration()
                ->setMiddlewares([$middleware])
        );
    }

    private function getBreadcrumbs(Client $client, RequestRecorder $recorder): array
    {
        $client->notifyError('Some error', 'Some message');
        $client->flush();

        return $recorder->getReports()[0]['breadcrumbs'];
    }
}
