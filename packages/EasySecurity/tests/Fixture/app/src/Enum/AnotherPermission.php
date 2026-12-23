<?php
declare(strict_types=1);

namespace EonX\EasySecurity\Tests\Fixture\App\Enum;

enum AnotherPermission: string
{
    case ReportRead = 'report:read';

    case ReportWrite = 'report:write';
}
