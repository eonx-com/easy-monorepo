<?php
declare(strict_types=1);

namespace EonX\EasyAsync\Tests\Stub\Exception;

use PDOException;

final class StringCodeExceptionStub extends PDOException
{
    public function __construct(string $message)
    {
        parent::__construct($message);

        $this->code = 'HY000';
    }
}
