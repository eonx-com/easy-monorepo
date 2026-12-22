<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Stub\Executor;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Result;
use Doctrine\ORM\Query\Exec\AbstractSqlExecutor;

final class StatementListSqlExecutorStub extends AbstractSqlExecutor
{
    public function __construct(
        private readonly string $sql,
    ) {
        $this->sqlStatements = [$sql];
    }

    public function execute(Connection $conn, array $params, array $types): Result
    {
        return $conn->executeQuery($this->sql, $params, $types);
    }
}
