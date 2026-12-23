<?php
declare(strict_types=1);

namespace EonX\EasyPagination\Tests\Stub\Walker;

use Doctrine\ORM\Query\AST\SelectStatement;
use Doctrine\ORM\Query\Exec\PreparedExecutorFinalizer;
use Doctrine\ORM\Query\Exec\SqlFinalizer;
use Doctrine\ORM\Query\SqlOutputWalker;
use EonX\EasyPagination\Tests\Stub\Executor\StatementListSqlExecutorStub;
use LogicException;

final class StatementListSqlWalkerStub extends SqlOutputWalker
{
    public function getFinalizer(mixed $AST): SqlFinalizer
    {
        if ($AST instanceof SelectStatement === false) {
            throw new LogicException('Only SELECT statements are supported.');
        }

        return new PreparedExecutorFinalizer(new StatementListSqlExecutorStub($this->walkSelectStatement($AST)));
    }
}
