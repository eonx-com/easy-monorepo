<?php
declare(strict_types=1);

namespace EonX\EasySwoole\Tests\Stub\Statement;

use PDO;
use PDOException;
use PDOStatement;

final class ThrowingPdoStatementStub extends PDOStatement
{
    public function bindParam(
        int|string $param,
        mixed &$var,
        int $type = PDO::PARAM_STR,
        int $maxLength = 0,
        mixed $driverOptions = null,
    ): bool {
        throw new PDOException('Some statement error');
    }

    public function bindValue(int|string $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        throw new PDOException('Some statement error');
    }

    public function columnCount(): int
    {
        throw new PDOException('Some statement error');
    }

    public function fetch(
        int $mode = PDO::FETCH_DEFAULT,
        int $cursorOrientation = PDO::FETCH_ORI_NEXT,
        int $cursorOffset = 0,
    ): mixed {
        throw new PDOException('Some statement error');
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        throw new PDOException('Some statement error');
    }

    public function rowCount(): int
    {
        throw new PDOException('Some statement error');
    }
}
