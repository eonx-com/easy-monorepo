<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Stub\Connection;

use ArrayObject;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Middleware\AbstractConnectionMiddleware;
use Doctrine\DBAL\Driver\Result;
use Doctrine\DBAL\Driver\Statement;

final class RowsEstimateConnectionStub extends AbstractConnectionMiddleware
{
    /**
     * @param \ArrayObject<int, string> $queries
     */
    public function __construct(
        Connection $connection,
        private readonly ArrayObject $queries,
        private readonly int $estimateFactor,
    ) {
        parent::__construct($connection);
    }

    public function prepare(string $sql): Statement
    {
        $this->queries->append($sql);

        return parent::prepare($this->replaceExplain($sql));
    }

    public function query(string $sql): Result
    {
        $this->queries->append($sql);

        return parent::query($this->replaceExplain($sql));
    }

    private function replaceExplain(string $sql): string
    {
        return (string) \preg_replace(
            '/^EXPLAIN (?:QUERY PLAN )?(.+)$/s',
            \sprintf(
                "SELECT 'Seq Scan on items (cost=0.00..1.00 rows=' || (COUNT(*) * %d) || ' width=4)'"
                . ' AS "QUERY PLAN" FROM ($1)',
                $this->estimateFactor
            ),
            $sql
        );
    }
}
